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
use Simplysmart\Polygon\Auth\CreateZoneAccount;
use Simplysmart\Polygon\Contracts\ZoneRegistry;
use Simplysmart\Polygon\Enums\EventChannel;
use Simplysmart\Polygon\EventLog\EventLog;
use Simplysmart\Polygon\Install\Installer;
use Simplysmart\Polygon\Models\PolygonAccount;
use Simplysmart\Polygon\Tests\Fixtures\Zones\AlphaAccount;
use Simplysmart\Polygon\Tests\Integration\Zones\ZoneTestCase;

/**
 * Sekcja „Dziennik zdarzeń”: zdarzenia kont wszystkich stref z nazwą konta i opisem, filtry strefy, kanału, typu i dat;
 * tylko z `audit.view`.
 */
class PanelAuditTest extends ZoneTestCase
{
    private const string SUPPORT = 'support@simplysmart.pl';

    protected function setUp(): void
    {
        parent::setUp();

        config(['app.locale' => 'pl', 'polygon.locale.enabled' => ['pl']]);
        $this->app->make(Installer::class)->install();
    }

    public function test_events_of_all_zones_are_listed_and_filtered(): void
    {
        $alpha = $this->account(AlphaAccount::class, ['name' => 'Jan Kowalski', 'email' => 'jan@example.com']);
        $log = $this->app->make(EventLog::class);
        CarbonImmutable::setTestNow('2026-11-02 10:00:00');
        $log->record('alpha', $alpha->id, EventChannel::Security, 'sign_in', ip: '10.0.0.7');
        CarbonImmutable::setTestNow('2026-12-03 10:00:00');
        $log->record('alpha', $alpha->id, EventChannel::Security, 'role_assigned', context: ['role' => 'owner']);
        $log->record('alpha', 999999, EventChannel::Notification, 'status', 'Faktura wysłana');
        CarbonImmutable::setTestNow();
        $this->signedIn($this->support(), 'polygon');

        $this->get(route('polygon.audit.index'))->assertOk()->assertSee('Zdarzeń: 3')->assertSee('Jan Kowalski')->assertSee('#999999')->assertSee('Nadano rolę Właściciel')->assertSee('Faktura wysłana')->assertSee('10.0.0.7');
        $this->get(route('polygon.audit.index', ['channel' => 'notification']))->assertSee('Zdarzeń: 1')->assertDontSee('Jan Kowalski');
        $this->get(route('polygon.audit.index', ['type' => 'sign_in']))->assertSee('Zdarzeń: 1')->assertSee('Zalogowano');
        $this->get(route('polygon.audit.index', ['from' => '2026-12-01', 'to' => '2026-12-31']))->assertSee('Zdarzeń: 2');
        $this->get(route('polygon.audit.index', ['zone' => 'beta', 'from' => 'wczoraj']))->assertOk()->assertSee('Zdarzeń: 0')->assertSee('Brak zdarzeń dla tych filtrów.');
    }

    public function test_an_account_without_the_permission_cannot_open_the_log(): void
    {
        $guest = $this->app->make(CreateZoneAccount::class)->handle($this->app->make(ZoneRegistry::class)->get('polygon'), 'Gość', 'guest@example.com');
        $this->signedIn($guest, 'polygon');

        $this->get(route('polygon.audit.index'))->assertForbidden();
    }

    private function support(): PolygonAccount
    {
        return PolygonAccount::query()->get()->sole(static fn(PolygonAccount $account): bool => $account->emailAddress() === self::SUPPORT);
    }
}
