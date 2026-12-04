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

use Illuminate\Support\Facades\DB;
use Simplysmart\Polygon\Database\Seeders\CountriesSeeder;
use Simplysmart\Polygon\Database\Seeders\CurrenciesSeeder;
use Simplysmart\Polygon\Database\Seeders\HeroOrganizationSeeder;
use Simplysmart\Polygon\Enums\RecordStatus;
use Simplysmart\Polygon\Install\Installer;
use Simplysmart\Polygon\Models\Organization;
use Simplysmart\Polygon\Models\OrganizationMember;
use Simplysmart\Polygon\Permissions\OrganizationRoles;
use Simplysmart\Polygon\Organizations\OrganizationData;
use Simplysmart\Polygon\Organizations\OrganizationManagement;
use Simplysmart\Polygon\Organizations\OrganizationMembership;
use Simplysmart\Polygon\Tests\Fixtures\Zones\AlphaAccount;
use Simplysmart\Polygon\Tests\Fixtures\Zones\BetaAccount;
use Simplysmart\Polygon\Tests\Integration\Zones\ZoneTestCase;

/**
 * Sekcja „Organizacje”: drzewo z liczbą członków, karta z danymi i członkami (`organizations.view`), zakładanie pod
 * organizacją, zmiana danych i miejsca bez cykli, wyłączenie i włączenie bez organizacji operatora
 * (`organizations.manage`).
 */
class PanelOrganizationsTest extends ZoneTestCase
{
    use PanelAccounts;

    protected function setUp(): void
    {
        parent::setUp();

        config(['app.locale' => 'pl', 'polygon.locale.enabled' => ['pl']]);
        $this->seed([CurrenciesSeeder::class, CountriesSeeder::class, HeroOrganizationSeeder::class]);
        $this->app->make(Installer::class)->install();
    }

    public function test_the_hero_creates_edits_and_disables_organizations(): void
    {
        $this->signedIn($this->support(), 'polygon');
        $this->get(route('polygon.organizations.index'))->assertOk()->assertSee('Organizacji: 1')->assertSee('Operator')->assertSee('Nowa organizacja');

        $this->post(route('polygon.organizations.store'), ['name' => 'Acme', 'nip' => '526-104-08-28', 'email' => 'biuro@acme.test', 'postal_code' => '00-001', 'country_code' => 'PL'])
            ->assertSessionHasNoErrors();
        $acme = $this->named('Acme');
        $this->assertSame('5261040828', $acme->nip);
        $this->assertSame('biuro@acme.test', $acme->billing_email);
        $this->assertSame('PL', $acme->country_code);

        $this->post(route('polygon.organizations.store'), ['name' => 'Acme Kraków', 'parent' => $acme->token])->assertSessionHasNoErrors();
        $branch = $this->named('Acme Kraków');
        $this->assertSame($acme->id, $branch->parent_id);

        $this->put(route('polygon.organizations.update', ['organization' => $acme->token]), ['name' => 'Acme', 'parent' => $branch->token])
            ->assertSessionHasErrors('parent');
        $this->post(route('polygon.organizations.store'), ['name' => 'Zła', 'nip' => '1234567890', 'postal_code' => '0001', 'color' => 'red'])
            ->assertSessionHasErrors(['nip', 'postal_code', 'color']);

        $this->put(route('polygon.organizations.update', ['organization' => $branch->token]), ['name' => 'Acme Kraków', 'short_name' => 'KRK', 'city' => 'Kraków'])
            ->assertRedirect(route('polygon.organizations.show', ['organization' => $branch->token]));
        $branch->refresh();
        $this->assertNull($branch->parent_id);
        $this->assertSame('KRK', $branch->short_name);

        $this->post(route('polygon.organizations.active', ['organization' => $acme->token]), ['active' => 0])->assertSessionHasNoErrors();
        $acme->refresh();
        $this->assertFalse($acme->is_active);
        $this->assertSame(RecordStatus::Blocked, $acme->status);
        $this->post(route('polygon.organizations.store'), ['name' => 'Pod wyłączoną', 'parent' => $acme->token])->assertSessionHasErrors('parent');
        $this->post(route('polygon.organizations.active', ['organization' => $acme->token]), ['active' => 1]);
        $this->assertTrue($acme->refresh()->is_active);

        $this->post(route('polygon.organizations.active', ['organization' => Organization::query()->findOrFail(Organization::HERO_ID)->token]), ['active' => 0])
            ->assertSessionHasErrors('parent');
        $this->assertTrue(Organization::query()->findOrFail(Organization::HERO_ID)->is_active);
    }

    public function test_the_card_lists_members_of_all_zones(): void
    {
        $acme = $this->app->make(OrganizationManagement::class)
            ->create(new OrganizationData('Acme', details: ['city' => 'Gdańsk']));
        $alpha = $this->account(AlphaAccount::class, ['name' => 'Jan Kowalski', 'email' => 'jan@example.com']);
        $this->app->make(OrganizationMembership::class)->add($alpha, $acme);
        $this->signedIn($this->support(), 'polygon');

        $this->get(route('polygon.organizations.index'))->assertOk()->assertSee('Gdańsk');
        $this->get(route('polygon.organizations.show', ['organization' => $acme->token]))->assertOk()
            ->assertSee('Członkowie (1)')->assertSee('Jan Kowalski')->assertSee('jan@example.com')->assertSee('alpha');
        $this->get(route('polygon.organizations.show', ['organization' => 'missing']))->assertNotFound();
    }

    public function test_members_join_and_leave_with_their_roles(): void
    {
        $acme = $this->app->make(OrganizationManagement::class)->create(new OrganizationData('Acme'));
        $beta = $this->account(BetaAccount::class, ['name' => 'Ewa Lis', 'email' => 'ewa@example.com']);
        $this->signedIn($this->support(), 'polygon');

        $this->post(route('polygon.organizations.members.store', ['organization' => $acme->token]), ['member_zone' => 'beta', 'member_email' => 'nikt@example.com'])
            ->assertSessionHasErrors('member_email');
        $this->post(route('polygon.organizations.members.store', ['organization' => $acme->token]), ['member_zone' => 'nowhere', 'member_email' => 'ewa@example.com'])
            ->assertSessionHasErrors('member_zone');
        $this->post(route('polygon.organizations.members.store', ['organization' => $acme->token]), ['member_zone' => 'beta', 'member_email' => 'EWA@example.com'])
            ->assertSessionHasNoErrors()->assertRedirect(route('polygon.organizations.show', ['organization' => $acme->token]) . '#org-members');
        $this->app->make(OrganizationRoles::class)->assignIn($beta, ['owner'], $acme);
        $this->get(route('polygon.organizations.show', ['organization' => $acme->token]))->assertOk()
            ->assertSee('Członkowie (1)')->assertSee('Ewa Lis')->assertSee('Dodaj członka')->assertSee('Odłącz Ewa Lis');

        $this->delete(route('polygon.organizations.members.destroy', ['organization' => $acme->token, 'managedZone' => 'beta', 'account' => $beta->token]))
            ->assertSessionHasNoErrors();
        $this->assertSame([], $this->app->make(OrganizationRoles::class)->names($beta, $acme->id));
        $this->assertFalse(OrganizationMember::query()->where(Organization::FOREIGN_KEY, $acme->id)->exists());
        $this->assertTrue(DB::table('account_events')->where('zone', 'beta')->where('type', 'role_revoked')->exists());
        $this->delete(route('polygon.organizations.members.destroy', ['organization' => $acme->token, 'managedZone' => 'beta', 'account' => $beta->token]))->assertNotFound();
    }

    public function test_the_operator_organization_and_own_account_stay_unchanged(): void
    {
        $hero = Organization::query()->findOrFail(Organization::HERO_ID);
        $support = $this->support();
        $this->app->make(OrganizationMembership::class)->add($support, $hero);
        $this->signedIn($support, 'polygon');

        $this->get(route('polygon.organizations.show', ['organization' => $hero->token]))->assertOk()->assertDontSee('Dodaj członka')->assertSee('wyznacza rola hero');
        $this->post(route('polygon.organizations.members.store', ['organization' => $hero->token]), ['member_zone' => 'polygon', 'member_email' => 'support@simplysmart.pl'])
            ->assertSessionHasErrors('member_email');
        $this->delete(route('polygon.organizations.members.destroy', ['organization' => $hero->token, 'managedZone' => 'polygon', 'account' => $support->token]))
            ->assertSessionHasErrors('member');
        $this->assertTrue(OrganizationMember::query()->where(Organization::FOREIGN_KEY, $hero->id)->exists());
    }

    public function test_view_only_accounts_see_but_cannot_change(): void
    {
        $viewer = $this->polygonAccount('Marek Pomocnik', 'member@example.com', ['support']);
        $this->signedIn($viewer, 'polygon');
        $hero = Organization::query()->findOrFail(Organization::HERO_ID);

        $this->get(route('polygon.organizations.index'))->assertOk()->assertDontSee('Nowa organizacja')->assertDontSee('Wyłącz');
        $this->get(route('polygon.organizations.show', ['organization' => $hero->token]))->assertOk()->assertSee('<fieldset class="pg-panel__groups" disabled', false)->assertDontSee('Zapisz zmiany');
        $this->get(route('polygon.organizations.create'))->assertForbidden();
        $this->post(route('polygon.organizations.store'), ['name' => 'Acme'])->assertForbidden();
    }

    private function named(string $name): Organization
    {
        return Organization::query()->where('name', $name)->sole();
    }
}
