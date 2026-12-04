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

namespace Simplysmart\Polygon\Tests\Integration\Panel;

use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Artisan;
use Simplysmart\Polygon\Auth\CreateZoneAccount;
use Simplysmart\Polygon\Consent\ConsentCookie;
use Simplysmart\Polygon\Contracts\ZoneRegistry;
use Simplysmart\Polygon\Enums\ConsentDecision;
use Simplysmart\Polygon\Install\Installer;
use Simplysmart\Polygon\Models\CookieConsent;
use Simplysmart\Polygon\Models\PolygonAccount;
use Simplysmart\Polygon\Tests\Integration\Zones\ZoneTestCase;

/**
 * Rejestr zgód na cookies: zapis decyzji z paska zgody (bez IP, niezbędne zawsze, zły identyfikator i stara wersja
 * odrzucone), sekcja panelu „Zgody cookies” z podsumowaniem i wyszukiwaniem (`settings.view`) i czyszczenie starych wpisów.
 */
class PanelConsentsTest extends ZoneTestCase
{
    private const string SUPPORT = 'support@simplysmart.pl';

    private const string ID = '0b6c8b1e-3f2a-4c5d-9e8f-1a2b3c4d5e6f';

    protected function setUp(): void
    {
        parent::setUp();

        config(['app.locale' => 'pl', 'polygon.locale.enabled' => ['pl']]);
        $this->app->make(Installer::class)->install();
    }

    public function test_the_banner_decision_is_recorded_without_personal_data(): void
    {
        $this->postJson(route('polygon.consent.record'), ['consent_id' => self::ID, 'version' => ConsentCookie::VERSION, 'decision' => 'customized', 'categories' => ['analytics']])
            ->assertCreated()->assertJson(['recorded' => true]);
        $consent = CookieConsent::query()->sole();
        $this->assertSame(['necessary', 'analytics'], $consent->categories);
        $this->assertSame(ConsentDecision::Customized, $consent->decision);

        $this->postJson(route('polygon.consent.record'), ['consent_id' => 'not-a-uuid-not-a-uuid-not-a-uuid-123', 'version' => ConsentCookie::VERSION, 'decision' => 'accepted', 'categories' => []])->assertStatus(422);
        $this->postJson(route('polygon.consent.record'), ['consent_id' => self::ID, 'version' => ConsentCookie::VERSION + 1, 'decision' => 'accepted', 'categories' => []])->assertStatus(422);
        $this->postJson(route('polygon.consent.record'), ['consent_id' => self::ID, 'version' => ConsentCookie::VERSION, 'decision' => 'maybe', 'categories' => ['spying']])->assertStatus(422);
        $this->assertSame(1, CookieConsent::query()->count());
    }

    public function test_the_panel_summarises_and_searches_the_register(): void
    {
        foreach ([[self::ID, 'accepted', ['analytics', 'marketing']], ['1b6c8b1e-3f2a-4c5d-9e8f-1a2b3c4d5e6f', 'rejected', []], ['2b6c8b1e-3f2a-4c5d-9e8f-1a2b3c4d5e6f', 'rejected', []]] as [$id, $decision, $categories]) {
            $this->postJson(route('polygon.consent.record'), ['consent_id' => $id, 'version' => ConsentCookie::VERSION, 'decision' => $decision, 'categories' => $categories])->assertCreated();
        }

        $this->signedIn($this->support(), 'polygon');
        $this->get(route('polygon.consents.index'))->assertOk()
            ->assertSee('Ostatnie 30 dni — zgód: 3')->assertSee('67% decyzji')->assertSee('Wpisów: 3')->assertSee('Tylko niezbędne');
        $this->get(route('polygon.consents.index', ['id' => strtoupper(self::ID)]))->assertOk()->assertSee('Wpisów: 1')->assertSee(self::ID);
    }

    public function test_old_entries_are_pruned_and_the_section_needs_the_permission(): void
    {
        CarbonImmutable::setTestNow('2025-01-01 10:00:00');
        $this->postJson(route('polygon.consent.record'), ['consent_id' => self::ID, 'version' => ConsentCookie::VERSION, 'decision' => 'accepted', 'categories' => []])->assertCreated();
        CarbonImmutable::setTestNow();
        Artisan::call('polygon:consent:prune');
        $this->assertSame(0, CookieConsent::query()->count());

        $guest = $this->app->make(CreateZoneAccount::class)->handle($this->app->make(ZoneRegistry::class)->get('polygon'), 'Gość', 'guest@example.com');
        $this->signedIn($guest, 'polygon');
        $this->get(route('polygon.consents.index'))->assertForbidden();
    }

    private function support(): PolygonAccount
    {
        return PolygonAccount::query()->get()->sole(static fn(PolygonAccount $account): bool => $account->emailAddress() === self::SUPPORT);
    }
}
