<?php

declare(strict_types=1);

/**
 * This file is part of simplysmart/polygon.
 *
 * Copyright (c) 2026 Marcin Ulezalka <marcin.ulezalka@simplysmart.pl>
 *
 * Licensed under the Simplysmart Restricted Source License 1.0.
 * See the LICENSE file distributed with this source code.
 */

namespace Simplysmart\Polygon\Tests\Integration\Whistleblowing;

use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Simplysmart\Polygon\Database\History;
use Simplysmart\Polygon\Database\Seeders\HeroOrganizationSeeder;
use Simplysmart\Polygon\Enums\WhistleblowingCategory;
use Simplysmart\Polygon\Enums\WhistleblowingStatus;
use Simplysmart\Polygon\Models\Organization;
use Simplysmart\Polygon\Models\WhistleblowerMessage;
use Simplysmart\Polygon\Models\WhistleblowerReport;
use Simplysmart\Polygon\Tests\Support\ZonePackageTestCase;
use Simplysmart\Polygon\Whistleblowing\ReportData;
use Simplysmart\Polygon\Whistleblowing\Whistleblowing;

/**
 * Kanał zgłoszeń sygnalistów: zgłoszenie anonimowe z kodem sprawy pokazanym raz, szyfrowana treść, sprawa pod kodem
 * z odpowiedzią sygnalisty, rejestr tylko dla roli przyjmującej zgłoszenia w organizacji (nie dla właściciela),
 * potwierdzenie, zamknięcie z informacją zwrotną i usunięcie po terminie przechowywania razem z historią.
 */
class WhistleblowingTest extends ZonePackageTestCase
{
    use RefreshDatabase;

    private Organization $company;

    protected function zoneName(): string
    {
        return 'polygon';
    }

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(HeroOrganizationSeeder::class);
        $this->command('polygon:install')->assertSuccessful();
        $this->company = $this->organization('Firma Testowa');
    }

    public function test_an_anonymous_report_gets_a_case_code_shown_once_and_encrypted_content(): void
    {
        $this->get(route('polygon.whistleblowing.create', ['organization' => $this->company->token]))->assertOk()->assertSee('Firma Testowa');
        $inactive = $this->organization('Wyłączona');
        $inactive->forceFill(['is_active' => false])->save();
        $this->get(route('polygon.whistleblowing.create', ['organization' => $inactive->token]))->assertNotFound();

        $this->post(route('polygon.whistleblowing.store', ['organization' => $this->company->token]), ['category' => 'corruption', 'description' => 'Kierownik bierze łapówki od dostawców.'])
            ->assertRedirect(route('polygon.whistleblowing.submitted', ['organization' => $this->company->token]));
        $page = $this->get(route('polygon.whistleblowing.submitted', ['organization' => $this->company->token]))->assertOk();
        $content = $page->getContent();
        $this->assertIsString($content);
        preg_match('/[A-Z2-9]{4}(-[A-Z2-9]{4}){4}/', $content, $match);
        $code = $match[0] ?? '';
        $this->assertNotSame('', $code, 'Strona pokazuje kod sprawy.');
        $this->get(route('polygon.whistleblowing.submitted', ['organization' => $this->company->token]))->assertRedirect(route('polygon.whistleblowing.case'));

        $report = WhistleblowerReport::query()->sole();
        $this->assertSame([sprintf('SYG/%d/0001', now()->year), true, WhistleblowingCategory::Corruption], [$report->name, $report->anonymous(), $report->category]);
        $stored = DB::table(WhistleblowerReport::TABLE)->value(WhistleblowerReport::DESCRIPTION);
        $this->assertIsString($stored);
        $this->assertStringNotContainsString('łapówki', $stored);

        $this->post(route('polygon.whistleblowing.case.show'), ['code' => 'ZLY-KOD'])->assertSessionHasErrors('code');
        $this->post(route('polygon.whistleblowing.case.show'), ['code' => strtolower($code)])->assertOk()->assertSee($report->name);
        $this->post(route('polygon.whistleblowing.case.reply'), ['code' => $code, 'body' => 'Dodam, że chodzi o dział zakupów.'])->assertOk()->assertSee('Dodam, że chodzi o dział zakupów.');
        $this->assertTrue(WhistleblowerMessage::query()->sole()->from_reporter);
    }

    public function test_only_the_handler_role_reads_the_register_and_closes_a_report(): void
    {
        [$report, $code] = $this->app->make(Whistleblowing::class)->submit($this->company, new ReportData(WhistleblowingCategory::Privacy, 'Dane klientów w publicznym folderze.', null, 'Jan Kowalski', 'jan@example.com'));

        $this->signInWithRoles('wlasciciel@example.com', ['owner']);
        $this->get(route('polygon.whistleblowing.index'))->assertForbidden();
        $this->post(route($this->zone()->routeName('auth.logout')));

        $this->signInWithRoles('etyka@example.com', ['whistleblowing']);
        $this->get(route('polygon.whistleblowing.index'))->assertOk()->assertSee($report->name);
        $show = route('polygon.whistleblowing.show', ['report' => $report->token]);
        $this->get($show)->assertOk()->assertSee('Dane klientów w publicznym folderze.')->assertSee('jan@example.com');
        $this->put(route('polygon.whistleblowing.update', ['report' => $report->token]), ['action' => 'message', 'text' => 'Dziękujemy, sprawdzamy.'])->assertRedirect($show);
        $this->put(route('polygon.whistleblowing.update', ['report' => $report->token]), ['action' => 'close', 'text' => 'Folder zabezpieczony, przeszkolono zespół.'])->assertRedirect($show);

        $report->refresh();
        $this->assertSame(WhistleblowingStatus::Closed, $report->status);
        $this->assertNotNull($report->acknowledged_at);
        $this->assertSame(now()->endOfYear()->addYears(3)->toDateString(), $report->retain_until?->toDateString());
        $this->post(route('polygon.whistleblowing.case.show'), ['code' => $code])->assertOk()->assertSee('Folder zabezpieczony')->assertSee('Dziękujemy, sprawdzamy.');
    }

    public function test_reports_past_retention_are_deleted_with_their_history(): void
    {
        $whistleblowing = $this->app->make(Whistleblowing::class);
        [$report] = $whistleblowing->submit($this->company, new ReportData(WhistleblowingCategory::Other, 'Opis do usunięcia po terminie.', null, null, null));
        $whistleblowing->replyAsReporter($report, 'Uzupełnienie.');
        $whistleblowing->close($report, 'Zamknięte.', CarbonImmutable::parse('2026-03-01'));

        $this->assertSame(0, $whistleblowing->prune(CarbonImmutable::parse('2029-12-31')));
        $this->assertSame(1, $whistleblowing->prune(CarbonImmutable::parse('2030-01-01')));
        $this->assertSame([0, 0, 0, 0], [
            WhistleblowerReport::withTrashed()->count(),
            WhistleblowerMessage::query()->count(),
            DB::table(History::tableFor(WhistleblowerReport::TABLE))->count(),
            DB::table(History::tableFor(WhistleblowerMessage::TABLE))->count(),
        ]);
    }

    /**
     * @param list<string> $roles
     */
    private function signInWithRoles(string $email, array $roles): void
    {
        $account = $this->zoneStaff($email, 'Osoba', [$this->company->id => $roles]);
        $this->signInCode($account);
        $this->post(route($this->zone()->routeName('auth.pin-setup.store')), ['pin' => self::PIN, 'pin_confirmation' => self::PIN]);
    }
}
