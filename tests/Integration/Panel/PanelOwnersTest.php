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

use Simplysmart\Polygon\Auth\CreateZoneAccount;
use Simplysmart\Polygon\Contracts\ZoneRegistry;
use Simplysmart\Polygon\Database\Seeders\HeroOrganizationSeeder;
use Simplysmart\Polygon\Install\Installer;
use Simplysmart\Polygon\Models\Organization;
use Simplysmart\Polygon\Models\PolygonAccount;
use Simplysmart\Polygon\Organizations\OrganizationData;
use Simplysmart\Polygon\Organizations\OrganizationManagement;
use Simplysmart\Polygon\Permissions\OrganizationRoles;
use Simplysmart\Polygon\Permissions\ZoneOwnerProvisioners;
use Simplysmart\Polygon\Tests\Fixtures\Zones\AlphaAccount;
use Simplysmart\Polygon\Tests\Fixtures\Zones\BetaAccount;
use Simplysmart\Polygon\Tests\Integration\Zones\ZoneTestCase;

/**
 * Sekcja „Właściciele stref”: strefy z rejestru Permissions\ZoneOwnerProvisioners z właścicielami (`owners.view`),
 * założenie właściciela w organizacji albo w całej strefie, istniejące konto zamiast nowego, organizacja wymagana
 * w strefie z kontekstami organizacji, wpis `role_assigned` z aktorem (`owners.assign`).
 */
class PanelOwnersTest extends ZoneTestCase
{
    private const string SUPPORT = 'support@simplysmart.pl';

    protected function setUp(): void
    {
        parent::setUp();

        config(['app.locale' => 'pl', 'polygon.locale.enabled' => ['pl']]);
        $this->seed(HeroOrganizationSeeder::class);
        $this->app->make(Installer::class)->install();
    }

    public function test_without_registered_zones_the_section_explains_how_to_add_one(): void
    {
        $this->signedIn($this->support(), 'polygon');

        $this->get(route('polygon.owners.index'))->assertOk()->assertSee('Żadna strefa nie zakłada właścicieli.');
    }

    public function test_the_hero_provisions_owners_in_zones(): void
    {
        $provisioners = $this->app->make(ZoneOwnerProvisioners::class);
        $provisioners->addDefault('alpha');
        $provisioners->addDefault('beta');
        $acme = $this->app->make(OrganizationManagement::class)->create(new OrganizationData('Acme'));
        $existing = $this->account(AlphaAccount::class, ['name' => 'Jan Kowalski', 'email' => 'jan@example.com']);
        $this->signedIn($this->support(), 'polygon');
        $this->get(route('polygon.owners.index'))->assertOk()->assertSee('Nowy właściciel')->assertSee('Strefa alpha (0)')->assertSee('beta — w organizacjach');

        $this->post(route('polygon.owners.store'), ['zone' => 'alpha', 'organization' => $acme->token, 'name' => 'Inny', 'email' => 'jan@example.com'])->assertSessionHasNoErrors();
        $this->assertSame(1, AlphaAccount::query()->count());
        $roles = $this->app->make(OrganizationRoles::class);
        $this->assertSame(['owner'], $roles->names($existing, $acme->id));

        $this->post(route('polygon.owners.store'), ['zone' => 'alpha', 'name' => 'Ewa Lis', 'email' => 'ewa@example.com'])->assertSessionHasNoErrors();
        $ewa = AlphaAccount::query()->where('name', 'Ewa Lis')->sole();
        $this->assertSame(['owner'], $roles->names($ewa, null));

        $this->post(route('polygon.owners.store'), ['zone' => 'beta', 'name' => 'Adam', 'email' => 'adam@example.com'])->assertSessionHasErrors('organization');
        $this->assertSame(0, BetaAccount::query()->count());
        $this->post(route('polygon.owners.store'), ['zone' => 'gamma', 'name' => 'Adam', 'email' => 'adam@example.com'])->assertSessionHasErrors('zone');

        $this->get(route('polygon.owners.index'))->assertSee('Strefa alpha (2)')->assertSee('Jan Kowalski')->assertSee('Acme')->assertSee('Cała strefa');
        $this->assertDatabaseHas('account_events', ['zone' => 'alpha', 'account_id' => $ewa->id, 'type' => 'role_assigned']);
    }

    public function test_view_only_accounts_cannot_provision(): void
    {
        $this->app->make(ZoneOwnerProvisioners::class)->addDefault('alpha');
        $viewer = $this->app->make(CreateZoneAccount::class)->handle($this->app->make(ZoneRegistry::class)->get('polygon'), 'Marek', 'member@example.com', ['support']);
        $this->signedIn($viewer, 'polygon');

        $this->get(route('polygon.owners.index'))->assertOk()->assertDontSee('Nowy właściciel');
        $this->post(route('polygon.owners.store'), ['zone' => 'alpha', 'name' => 'Ewa', 'email' => 'ewa@example.com'])->assertForbidden();
        $this->assertSame(0, Organization::query()->whereKeyNot(Organization::HERO_ID)->count());
    }

    private function support(): PolygonAccount
    {
        return PolygonAccount::query()->get()->sole(static fn(PolygonAccount $account): bool => $account->emailAddress() === self::SUPPORT);
    }
}
