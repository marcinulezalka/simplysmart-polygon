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

use Simplysmart\Polygon\Database\Seeders\CountriesSeeder;
use Simplysmart\Polygon\Database\Seeders\CurrenciesSeeder;
use Simplysmart\Polygon\Database\Seeders\HeroOrganizationSeeder;
use Simplysmart\Polygon\Install\Installer;
use Simplysmart\Polygon\Organizations\OrganizationData;
use Simplysmart\Polygon\Organizations\OrganizationManagement;
use Simplysmart\Polygon\Models\Organization;
use Simplysmart\Polygon\Tests\Integration\Zones\ZoneTestCase;

/**
 * Wyszukiwarka panelu: pole w górnym pasku, wyniki z sekcji, organizacji, administratorów i słowników, zakres z dłuższą
 * listą oraz pomijanie zakresów, do których konto nie ma uprawnienia.
 */
class PanelSearchTest extends ZoneTestCase
{
    use PanelAccounts;

    protected function setUp(): void
    {
        parent::setUp();

        config(['app.locale' => 'pl', 'polygon.locale.enabled' => ['pl']]);
        $this->seed([CurrenciesSeeder::class, CountriesSeeder::class, HeroOrganizationSeeder::class]);
        $this->app->make(Installer::class)->install();
    }

    public function test_the_search_finds_sections_organizations_administrators_and_dictionaries(): void
    {
        $this->app->make(OrganizationManagement::class)->create(new OrganizationData('Polna Klinika', null, ['city' => 'Kraków', 'nip' => '5261040828']), Organization::query()->findOrFail(Organization::HERO_ID));
        $this->signedIn($this->support(), 'polygon');

        $this->get(route('polygon.dashboard'))->assertOk()->assertSee('role="search"', false)->assertSee('Szukaj w panelu');
        $this->get(route('polygon.search', ['q' => 'pol']))->assertOk()
            ->assertSee('Polna Klinika')->assertSee('Kraków')
            ->assertSee('Kraje')->assertSee('Polska')
            ->assertDontSee('Brak wyników');
        $this->get(route('polygon.search', ['q' => '5261040828']))->assertOk()->assertSee('Polna Klinika');
        $this->get(route('polygon.search', ['q' => 'organiz']))->assertOk()->assertSee('Sekcje panelu')->assertSee('Drzewo organizacji');
        $this->get(route('polygon.search', ['q' => 'support@simplysmart.pl', 'scope' => 'administrators']))->assertOk()
            ->assertSee('support@simplysmart.pl')->assertSee('Pełna lista: Administratorzy');
        $this->get(route('polygon.search', ['q' => 'p']))->assertOk()->assertSee('Wpisz co najmniej 2 znaki.');
        $this->get(route('polygon.search', ['q' => 'zzzqqq']))->assertOk()->assertSee('Brak wyników dla „zzzqqq”.');
    }

    public function test_a_long_group_links_to_its_scope(): void
    {
        $this->signedIn($this->support(), 'polygon');

        $this->get(route('polygon.search', ['q' => 'a']))->assertOk()->assertSee('Wpisz co najmniej');
        $all = $this->get(route('polygon.search', ['q' => 'an']))->assertOk();
        $all->assertSee('Więcej: Kraje');
        $this->get(route('polygon.search', ['q' => 'an', 'scope' => 'countries']))->assertOk()->assertSee('Pełna lista: Kraje')->assertDontSee('Więcej: Kraje');
    }

    public function test_scopes_without_permission_are_skipped(): void
    {
        $this->signedIn($this->polygonAccount(), 'polygon');

        $this->get(route('polygon.search', ['q' => 'pol']))->assertOk()->assertDontSee('Polska')->assertDontSee('Operator');
        $this->get(route('polygon.search', ['q' => 'pol', 'scope' => 'countries']))->assertOk()->assertDontSee('Polska');
    }
}
