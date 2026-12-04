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

use Illuminate\Routing\Router;
use Simplysmart\Polygon\Contracts\ZoneRegistry;
use Simplysmart\Polygon\Install\Installer;
use Simplysmart\Polygon\Models\PolygonAccount;
use Simplysmart\Polygon\Tests\Integration\Zones\ZoneTestCase;
use Simplysmart\Polygon\Zones\PolygonPermission;
use Simplysmart\Polygon\Zones\ZonePermission;
use Simplysmart\Polygon\Zones\ZoneRedirects;

/**
 * Panel zarządzania strefy `polygon`: pulpit jako strona startowa, layout M3 z nawigacją według uprawnień tras
 * (Navigation\ZoneNavigation) i karty sekcji na pulpicie.
 */
class PanelTest extends ZoneTestCase
{
    private const string SUPPORT = 'support@simplysmart.pl';

    protected function setUp(): void
    {
        parent::setUp();

        $this->app->make(Installer::class)->install();
        $router = $this->app->make(Router::class);
        $router->get('polygon/zones', static fn(): string => 'zones')->middleware(ZonePermission::middleware(PolygonPermission::ZonesView))->name('polygon.zones.index');
        $router->getRoutes()->refreshNameLookups();
    }

    public function test_a_guest_signs_in_first(): void
    {
        $this->get('/polygon/dashboard')->assertRedirect(route('polygon.auth.login'));
    }

    public function test_the_dashboard_shows_sections_the_account_may_open(): void
    {
        $this->signedIn($this->support(), 'polygon');

        $this->get(route('polygon.dashboard'))
            ->assertOk()
            ->assertSee('<title>Pulpit — ', false)
            ->assertSee('class="pg-skip-link" href="#pg-panel-content"', false)
            ->assertSee('aria-current="page"', false)
            ->assertSee('Strefy i konta')
            ->assertSee('Dokumentacja')
            ->assertSee(route('polygon.zones.index'), false)
            ->assertSee('Dokumenty prawne')
            ->assertSee('Administratorzy')
            ->assertDontSee('Organizacje');
    }

    public function test_an_account_without_permissions_sees_only_open_sections(): void
    {
        $account = $this->account(PolygonAccount::class, ['email' => 'guest@example.com']);
        $this->signedIn($account, 'polygon');

        $this->get(route('polygon.dashboard'))
            ->assertOk()
            ->assertSee('Dokumentacja')
            ->assertDontSee('Strefy i konta');
    }

    public function test_the_zone_home_is_the_dashboard(): void
    {
        $zone = $this->app->make(ZoneRegistry::class)->get('polygon');

        $this->assertSame(route('polygon.dashboard'), $this->app->make(ZoneRedirects::class)->homeFor($zone, $this->support()));
    }

    private function support(): PolygonAccount
    {
        return PolygonAccount::query()->get()->sole(static fn(PolygonAccount $account): bool => $account->emailAddress() === self::SUPPORT);
    }
}
