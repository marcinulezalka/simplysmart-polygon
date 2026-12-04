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
use Simplysmart\Polygon\EventLog\EventLog;
use Simplysmart\Polygon\Install\Installer;
use Simplysmart\Polygon\Models\PolygonAccount;
use Simplysmart\Polygon\Models\ZoneAccount;
use Simplysmart\Polygon\Permissions\OrganizationRoles;
use Simplysmart\Polygon\Queries\Accounts\ZoneAccounts;
use Simplysmart\Polygon\Tests\Integration\Zones\ZoneTestCase;
use Simplysmart\Polygon\Zones\ZoneDefinition;

/**
 * Sekcja „Administratorzy”: konta panelu z rolami, nowe konto z rolą, nadanie i odebranie roli — tylko ról, których
 * uprawnienia ma nadający, nigdy na własnym koncie; zmiana ról trafia do dziennika bezpieczeństwa konta.
 */
class PanelAdministratorsTest extends ZoneTestCase
{
    private const string SUPPORT = 'support@simplysmart.pl';

    protected function setUp(): void
    {
        parent::setUp();

        config(['app.locale' => 'pl', 'polygon.locale.enabled' => ['pl']]);
        $this->app->make(Installer::class)->install();
    }

    public function test_the_hero_creates_an_administrator_and_changes_roles(): void
    {
        $this->signedIn($this->support(), 'polygon');
        $this->get(route('polygon.administrators.index'))->assertOk()->assertSee('Simplysmart Support')->assertSee('Ty')->assertSee('Nowy administrator');

        $this->post(route('polygon.administrators.store'), ['name' => 'Ola Nowa', 'email' => 'ola@example.com', 'role' => 'support'])->assertRedirect(route('polygon.administrators.index'));
        $ola = $this->app->make(ZoneAccounts::class)->findByEmail($this->polygon(), 'ola@example.com');
        $this->assertInstanceOf(ZoneAccount::class, $ola);
        $this->assertSame(['support'], $this->roles($ola));
        $this->post(route('polygon.administrators.store'), ['name' => 'Ola Druga', 'email' => 'ola@example.com', 'role' => 'support'])->assertSessionHasErrors('email');

        $this->post(route('polygon.administrators.roles.assign', ['account' => $ola->token]), ['role' => 'owner']);
        $this->assertSame(['owner', 'support'], $this->roles($ola));
        $this->delete(route('polygon.administrators.roles.revoke', ['account' => $ola->token, 'role' => 'support']));
        $this->assertSame(['owner'], $this->roles($ola));
        $this->get(route('polygon.administrators.index'))->assertSee('Odebrano rolę');

        $types = app('db')->table(EventLog::TABLE)->where(EventLog::ACCOUNT_ID, $ola->id)->orderBy('id')->pluck(EventLog::TYPE)->all();
        $this->assertSame(['role_assigned', 'role_assigned', 'role_revoked', 'access_revoked'], $types);

        $own = $this->support();
        $this->delete(route('polygon.administrators.roles.revoke', ['account' => $own->token, 'role' => 'hero']))->assertSessionHasErrors('role');
        $this->assertSame(['hero'], $this->roles($own));
    }

    public function test_an_owner_cannot_grant_roles_broader_than_their_own(): void
    {
        $owner = $this->create('Olga Właścicielka', 'owner@example.com', ['owner']);
        $member = $this->create('Marek Pomocnik', 'member@example.com', ['support']);
        $this->signedIn($owner, 'polygon');

        $page = $this->get(route('polygon.administrators.index'))->assertOk();
        $this->assertStringNotContainsString('<option value="hero"', (string) $page->getContent());

        $this->post(route('polygon.administrators.roles.assign', ['account' => $member->token]), ['role' => 'hero'])->assertSessionHasErrors('role');
        $this->delete(route('polygon.administrators.roles.revoke', ['account' => $this->support()->token, 'role' => 'hero']))->assertSessionHasErrors('role');
        $this->post(route('polygon.administrators.store'), ['name' => 'Hubert', 'email' => 'hero2@example.com', 'role' => 'hero'])->assertSessionHasErrors('role');
        $this->assertSame(['support'], $this->roles($member));
        $this->assertSame(['hero'], $this->roles($this->support()));
    }

    public function test_an_account_without_permissions_cannot_open_or_change_administrators(): void
    {
        $guest = $this->create('Gość', 'guest@example.com', []);
        $this->signedIn($guest, 'polygon');

        $this->get(route('polygon.administrators.index'))->assertForbidden();
        $this->post(route('polygon.administrators.roles.assign', ['account' => $guest->token]), ['role' => 'hero'])->assertForbidden();
        $this->post(route('polygon.administrators.store'), ['name' => 'X', 'email' => 'x@example.com', 'role' => 'hero'])->assertForbidden();
    }

    /**
     * @return list<string>
     */
    private function roles(ZoneAccount $account): array
    {
        return $this->app->make(OrganizationRoles::class)->names($account, null);
    }

    /**
     * @param list<string> $roles
     */
    private function create(string $name, string $email, array $roles): ZoneAccount
    {
        return $this->app->make(CreateZoneAccount::class)->handle($this->polygon(), $name, $email, $roles);
    }

    private function polygon(): ZoneDefinition
    {
        return $this->app->make(ZoneRegistry::class)->get('polygon');
    }

    private function support(): PolygonAccount
    {
        return PolygonAccount::query()->get()->sole(static fn(PolygonAccount $account): bool => $account->emailAddress() === self::SUPPORT);
    }
}
