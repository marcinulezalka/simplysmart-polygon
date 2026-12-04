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
use Simplysmart\Polygon\Auth\AccountColumns;
use Simplysmart\Polygon\Auth\CreateZoneAccount;
use Simplysmart\Polygon\Contracts\ZoneRegistry;
use Simplysmart\Polygon\EventLog\EventLog;
use Simplysmart\Polygon\Install\Installer;
use Simplysmart\Polygon\Models\PolygonAccount;
use Simplysmart\Polygon\Models\ZoneAccount;
use Simplysmart\Polygon\Tests\Fixtures\Zones\AlphaAccount;
use Simplysmart\Polygon\Tests\Integration\Zones\ZoneTestCase;

/**
 * Sekcja „Strefy i konta”: strefy z liczbą kont, konta strefy z wyszukiwaniem i akcje na koncie (usunięcie PIN-u,
 * odblokowanie, wyłączenie) — bez własnego konta i bez zmiany administratora, który może więcej (eskalacja).
 */
class PanelZonesTest extends ZoneTestCase
{
    private const string SUPPORT = 'support@simplysmart.pl';

    protected function setUp(): void
    {
        parent::setUp();

        config(['app.locale' => 'pl', 'polygon.locale.enabled' => ['pl']]);
        $this->app->make(Installer::class)->install();
    }

    public function test_zones_and_their_accounts_are_listed_and_searched(): void
    {
        $this->account(AlphaAccount::class, ['email' => 'jan@example.com', 'name' => 'Jan Kowalski'], '1234');
        $this->account(AlphaAccount::class, ['email' => 'ewa@example.com', 'name' => 'Ewa Lis']);
        $this->signedIn($this->support(), 'polygon');

        $this->get(route('polygon.zones.index'))->assertOk()->assertSee('alpha')->assertSee(route('polygon.zones.accounts', ['managedZone' => 'alpha']), false);
        $this->get(route('polygon.zones.accounts', ['managedZone' => 'alpha']))->assertOk()->assertSee('Kont: 2')->assertSee('Jan Kowalski')->assertSee('Aktywne')->assertSee('Bez PIN-u');
        $this->get(route('polygon.zones.accounts', ['managedZone' => 'alpha', 'q' => 'kowal']))->assertOk()->assertSee('Kont: 1')->assertDontSee('Ewa Lis');
        $this->get(route('polygon.zones.accounts', ['managedZone' => 'alpha', 'q' => 'EWA@example.com']))->assertOk()->assertSee('Ewa Lis')->assertDontSee('Jan Kowalski');
        $this->get('/polygon/zones/unknown/accounts')->assertNotFound();
    }

    public function test_account_actions_change_the_account_of_another_zone(): void
    {
        $account = $this->account(AlphaAccount::class, ['email' => 'jan@example.com', AccountColumns::LOCKED_UNTIL => CarbonImmutable::now()->addHour()], '1234');
        $this->signedIn($this->support(), 'polygon');
        $accounts = route('polygon.zones.accounts', ['managedZone' => 'alpha']);
        $this->get($accounts)->assertSee('Zablokowane');

        $this->post($this->action('alpha', $account, 'unlock'))->assertRedirect($accounts);
        $this->assertFalse($account->refresh()->isLocked());
        $this->post($this->action('alpha', $account, 'reset-pin'));
        $this->assertFalse($account->refresh()->hasPin());
        $this->post($this->action('alpha', $account, 'deactivate'));
        $this->assertFalse($account->refresh()->is_active);
        $this->get($accounts)->assertSee('Wyłączono konto Anna Nowak')->assertSee('Wyłączone');
        $this->assertTrue(app('db')->table(EventLog::TABLE)->where(EventLog::ZONE, 'alpha')->where(EventLog::TYPE, 'access_revoked')->count() === 3);

        $this->post('/polygon/zones/alpha/accounts/' . $account->token . '/delete')->assertNotFound();
        $this->post('/polygon/zones/alpha/accounts/unknown/unlock')->assertNotFound();
    }

    public function test_administrators_are_protected_from_their_own_and_broader_changes(): void
    {
        $support = $this->support();
        $owner = $this->polygonAccount('Olga Właścicielka', 'owner@example.com', ['owner']);
        $viewer = $this->polygonAccount('Wiktor Wsparcie', 'viewer@example.com', ['support']);

        $this->signedIn($owner, 'polygon');
        $this->post($this->action('polygon', $owner, 'reset-pin'))->assertRedirect()->assertSessionHasErrors('account');
        $this->post($this->action('polygon', $support, 'deactivate'))->assertForbidden();
        $this->post($this->action('polygon', $viewer, 'deactivate'))->assertRedirect();
        $this->assertTrue($support->refresh()->is_active);
        $this->assertFalse($viewer->refresh()->is_active);

        $this->signedIn($this->polygonAccount('Piotr Podgląd', 'readonly@example.com', ['support']), 'polygon');
        $this->get(route('polygon.zones.accounts', ['managedZone' => 'alpha']))->assertOk()->assertDontSee('Usuń PIN');
        $this->post($this->action('polygon', $owner, 'deactivate'))->assertForbidden();
    }

    private function action(string $zone, ZoneAccount $account, string $action): string
    {
        return route('polygon.zones.accounts.action', ['managedZone' => $zone, 'account' => $account->token, 'action' => $action]);
    }

    /**
     * @param list<string> $roles
     */
    private function polygonAccount(string $name, string $email, array $roles): ZoneAccount
    {
        return $this->app->make(CreateZoneAccount::class)->handle($this->app->make(ZoneRegistry::class)->get('polygon'), $name, $email, $roles);
    }

    private function support(): PolygonAccount
    {
        return PolygonAccount::query()->get()->sole(static fn(PolygonAccount $account): bool => $account->emailAddress() === self::SUPPORT);
    }
}
