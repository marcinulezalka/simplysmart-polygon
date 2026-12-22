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

namespace Simplysmart\Polygon\Tests\Integration\MedicinalProducts;

use Illuminate\Console\Scheduling\Event;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Simplysmart\Polygon\Contracts\ZoneRegistry;
use Simplysmart\Polygon\Database\ColumnNames;
use Simplysmart\Polygon\Database\Seeders\HeroOrganizationSeeder;
use Simplysmart\Polygon\DictionarySync\DictionarySyncRunner;
use Simplysmart\Polygon\DictionarySync\RunDictionarySync;
use Simplysmart\Polygon\DictionaryUpdates\DictionaryUpdateRequests;
use Simplysmart\Polygon\Enums\DictionarySyncStatus;
use Simplysmart\Polygon\Enums\DictionarySyncTrigger;
use Simplysmart\Polygon\Enums\DictionaryUpdateStatus;
use Simplysmart\Polygon\Install\Installer;
use Simplysmart\Polygon\MedicinalProducts\MedicinalProductsUpdater;
use Simplysmart\Polygon\Models\DictionarySync;
use Simplysmart\Polygon\Models\MedicinalProduct;
use Simplysmart\Polygon\Models\MedicinalProductPackage;
use Simplysmart\Polygon\Tests\Fixtures\Zones\AlphaAccount;
use Simplysmart\Polygon\Tests\Integration\Panel\PanelAccounts;
use Simplysmart\Polygon\Tests\Integration\Zones\ZoneTestCase;

/**
 * Rejestr Produktów Leczniczych: synchronizacja raportu XML (produkty, opakowania, zmiany, wycofania liczone raz,
 * pusty GTIN, opakowania skasowane), plik uszkodzony bez wycofań, komenda i harmonogram, zatwierdzona prośba strefy
 * oraz zakładka słowników panelu (lista, wyszukiwanie, uprawnienia, synchronizacja).
 */
class MedicinalProductsTest extends ZoneTestCase
{
    use PanelAccounts;

    private const string URL = 'https://rpl.example.test/overall.xml';

    private string $report = '';

    private int $status = 200;

    protected function setUp(): void
    {
        parent::setUp();

        Http::preventStrayRequests();
        Http::fake([self::URL => fn(): mixed => Http::response($this->report, $this->status, ['Content-Type' => 'application/xml'])]);
        config(['app.locale' => 'pl', 'polygon.medicinal_products.url' => self::URL, 'polygon.dictionary_sync.retries' => 0]);
    }

    public function test_the_register_is_synchronised_with_exact_counts_and_withdrawals_counted_once(): void
    {
        $runner = $this->app->make(DictionarySyncRunner::class);

        $this->fakeReport('rpl-first.xml');
        $first = $runner->runNow(MedicinalProductsUpdater::KEY, DictionarySyncTrigger::Admin);

        $this->assertSame(DictionarySyncStatus::Completed, $first->status, (string) $first->error);
        $this->assertSame(['added' => 8, 'updated' => 0, 'deactivated' => 0, 'total' => 8], $first->result);
        $product = MedicinalProduct::query()->where(MedicinalProduct::RPL_ID, 'P1')->firstOrFail();
        $this->assertSame('Zoledronic acid Test', $product->name);
        $this->assertSame('Acidum zoledronicum', $product->common_name);
        $this->assertSame('M05BA08', $product->atc_codes);
        $this->assertSame('Bezterminowe', $product->authorisation_validity);
        $this->assertSame($product->computeChecksum(), $product->checksum);
        $this->assertSame(['05909991023652', null], $product->packages()->orderBy(MedicinalProductPackage::SOURCE_ID)->pluck(MedicinalProductPackage::GTIN)->all());
        $this->assertSame('4 fiol. 5 ml', MedicinalProductPackage::query()->where(MedicinalProductPackage::SOURCE_ID, '12')->value(ColumnNames::NAME));
        $this->assertSame('05909991023683', MedicinalProductPackage::query()->where(MedicinalProductPackage::SOURCE_ID, '21')->value(MedicinalProductPackage::GTIN));
        $this->assertFalse(MedicinalProductPackage::query()->where(MedicinalProductPackage::SOURCE_ID, '32')->exists());

        $this->fakeReport('rpl-second.xml');
        $second = $runner->runNow(MedicinalProductsUpdater::KEY, DictionarySyncTrigger::Schedule);

        $this->assertSame(['added' => 2, 'updated' => 1, 'deactivated' => 3, 'total' => 7], $second->result);
        $withdrawn = MedicinalProduct::query()->where(MedicinalProduct::RPL_ID, 'P3')->firstOrFail();
        $this->assertFalse($withdrawn->is_active);
        $this->assertSame(0, $withdrawn->packages()->where(ColumnNames::IS_ACTIVE, true)->count());
        $this->assertSame(2, $withdrawn->packages()->count());
        $this->assertSame('Edelan Forte Test', MedicinalProduct::query()->where(MedicinalProduct::RPL_ID, 'P2')->value(ColumnNames::NAME));

        $third = $runner->runNow(MedicinalProductsUpdater::KEY, DictionarySyncTrigger::Schedule);
        $this->assertSame(['added' => 0, 'updated' => 0, 'deactivated' => 0, 'total' => 7], $third->result);
    }

    public function test_a_truncated_or_unavailable_register_fails_without_withdrawing_anything(): void
    {
        $runner = $this->app->make(DictionarySyncRunner::class);
        $this->fakeReport('rpl-first.xml');
        $runner->runNow(MedicinalProductsUpdater::KEY, DictionarySyncTrigger::Admin);

        $this->fakeReport('rpl-truncated.xml');
        $truncated = $runner->runNow(MedicinalProductsUpdater::KEY, DictionarySyncTrigger::Admin);
        $this->assertSame(DictionarySyncStatus::Failed, $truncated->status);
        $this->assertStringContainsString('malformed XML', (string) $truncated->error);

        $this->report = '';
        $this->status = 503;
        $unavailable = $runner->runNow(MedicinalProductsUpdater::KEY, DictionarySyncTrigger::Admin);
        $this->assertSame(DictionarySyncStatus::Failed, $unavailable->status);
        $this->assertStringContainsString('503', (string) $unavailable->error);

        $this->assertSame(3, MedicinalProduct::query()->where(ColumnNames::IS_ACTIVE, true)->count());
        $this->assertSame(5, MedicinalProductPackage::query()->where(ColumnNames::IS_ACTIVE, true)->count());
    }

    public function test_the_command_queues_a_run_or_runs_now_and_the_schedule_runs_weekly(): void
    {
        $this->fakeReport('rpl-first.xml');
        $this->command('polygon:medicinal-products:sync', ['--now' => true])->expectsOutputToContain('Dodano: 8')->assertSuccessful();

        Queue::fake();
        $this->command('polygon:medicinal-products:sync')->assertSuccessful();
        Queue::assertPushed(RunDictionarySync::class, static fn(RunDictionarySync $job): bool => $job->uniqueId() === MedicinalProductsUpdater::KEY);
        $this->assertSame(DictionarySyncTrigger::Schedule, DictionarySync::query()->latest('id')->firstOrFail()->trigger);

        $events = array_filter($this->app->make(Schedule::class)->events(), static fn(Event $event): bool => str_contains((string) $event->command, 'polygon:medicinal-products:sync'));
        $this->assertCount(1, $events);
        $this->assertSame('15 3 * * 0', array_values($events)[0]->expression);
    }

    public function test_an_approved_zone_request_synchronises_the_register(): void
    {
        $this->fakeReport('rpl-first.xml');
        $updates = $this->app->make(DictionaryUpdateRequests::class);
        $account = $this->account(AlphaAccount::class);
        $request = $updates->request(MedicinalProductsUpdater::KEY, $this->app->make(ZoneRegistry::class)->get('alpha'), $account, null);
        $this->assertSame('Rejestr Produktów Leczniczych', $request->name);

        $updates->approve($request, 7);

        $this->assertSame(DictionaryUpdateStatus::Done, $request->refresh()->status);
        $sync = DictionarySync::query()->sole();
        $this->assertSame(DictionarySyncTrigger::Request, $sync->trigger);
        $this->assertSame('alpha', $sync->zone);
        $this->assertSame(3, MedicinalProduct::query()->count());
    }

    public function test_the_panel_tab_lists_searches_and_synchronises_with_permissions(): void
    {
        $this->seed(HeroOrganizationSeeder::class);
        $this->app->make(Installer::class)->install();
        $this->fakeReport('rpl-first.xml');
        $this->app->make(DictionarySyncRunner::class)->runNow(MedicinalProductsUpdater::KEY, DictionarySyncTrigger::Schedule);
        $route = route('polygon.dictionaries.medicinal-products');

        $this->signedIn($this->polygonAccount('Bez ról', 'none@example.com'), 'polygon');
        $this->get($route)->assertForbidden();

        $this->signedIn($this->polygonAccount('Wsparcie', 'support-view@example.com', ['support']), 'polygon');
        $this->get($route)->assertOk()->assertSee('Edelan Test')->assertSee('Harmonogram')->assertDontSee(route('polygon.dictionaries.medicinal-products.sync'));
        $this->get($route . '?q=mometason')->assertOk()->assertSee('Edelan Test')->assertDontSee('Paracetamol Test');
        $this->get($route . '?q=05909991023652')->assertOk()->assertSee('Zoledronic acid Test')->assertDontSee('Edelan Test');
        $this->get($route . '?q=N02BE')->assertOk()->assertSee('Paracetamol Test');
        $this->post(route('polygon.dictionaries.medicinal-products.sync'))->assertForbidden();

        Queue::fake();
        $this->signedIn($this->support(), 'polygon');
        $this->get($route)->assertOk()->assertSee(route('polygon.dictionaries.medicinal-products.sync'));
        $this->post(route('polygon.dictionaries.medicinal-products.sync'))->assertRedirect($route)->assertSessionHas('status');
        Queue::assertPushed(RunDictionarySync::class);
        $running = DictionarySync::query()->latest('id')->firstOrFail();
        $this->assertSame(DictionarySyncTrigger::Admin, $running->trigger);
        $this->assertSame('polygon', $running->zone);

        $this->post(route('polygon.dictionaries.medicinal-products.sync'))->assertRedirect($route)->assertSessionHasErrors('sync');
    }

    private function fakeReport(string $file): void
    {
        $this->report = (string) file_get_contents(dirname(__DIR__, 2) . '/Fixtures/MedicinalProducts/' . $file);
        $this->status = 200;
    }
}
