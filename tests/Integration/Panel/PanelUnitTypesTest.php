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
use Simplysmart\Polygon\Models\Organization;
use Simplysmart\Polygon\Models\OrganizationUnitType;

/**
 * Sekcja „Typy jednostek”: lista (`settings.view`), dodanie z kodem z nazwy, zmiana, wyłączenie (`settings.manage`)
 * i typ jednostki w formularzu organizacji — wyłączonego typu nie da się wybrać na nowo.
 */
class PanelUnitTypesTest extends \Simplysmart\Polygon\Tests\Integration\Zones\ZoneTestCase
{
    use PanelAccounts;

    protected function setUp(): void
    {
        parent::setUp();

        config(['app.locale' => 'pl', 'polygon.locale.enabled' => ['pl']]);
        $this->seed([CurrenciesSeeder::class, CountriesSeeder::class, HeroOrganizationSeeder::class]);
        $this->app->make(Installer::class)->install();
    }

    public function test_the_hero_manages_unit_types(): void
    {
        $this->signedIn($this->support(), 'polygon');
        $this->get(route('polygon.dashboard'))->assertOk()->assertSee('Typy jednostek');

        $this->post(route('polygon.unit-types.store'), ['_form' => 'new', 'name' => 'Poradnia dziecięca', 'number_prefix' => 'por-', 'icon' => 'heart', 'is_public' => '1'])
            ->assertSessionHasNoErrors();
        $type = OrganizationUnitType::query()->where('name', 'Poradnia dziecięca')->sole();
        $this->assertSame('poradnia_dziecieca', $type->code);
        $this->assertSame('POR-', $type->number_prefix);
        $this->assertTrue($type->is_public);
        $this->assertFalse($type->is_internal);

        $this->post(route('polygon.unit-types.store'), ['name' => 'Poradnia dziecięca', 'icon' => 'heart'])->assertSessionHasNoErrors();
        $this->assertTrue(OrganizationUnitType::query()->where('code', 'poradnia_dziecieca_2')->exists());
        $this->post(route('polygon.unit-types.store'), ['name' => '', 'number_prefix' => 'zły prefiks!', 'icon' => 'rocket'])
            ->assertSessionHasErrors(['name', 'number_prefix', 'icon']);

        $this->put(route('polygon.unit-types.update', ['unitType' => $type->token]), ['name' => 'Poradnia', 'number_prefix' => 'P/', 'icon' => 'cross', 'is_internal' => '1'])
            ->assertSessionHasNoErrors();
        $type->refresh();
        $this->assertSame(['Poradnia', 'P/', 'cross', true, false], [$type->name, $type->number_prefix, $type->icon, $type->is_internal, $type->is_public]);
        $this->assertSame('poradnia_dziecieca', $type->code);

        $this->post(route('polygon.organizations.store'), ['name' => 'Poradnia Kraków', 'unit_type' => $type->token])->assertSessionHasNoErrors();
        $unit = Organization::query()->where('name', 'Poradnia Kraków')->sole();
        $this->assertSame($type->id, $unit->unit_type_id);
        $this->get(route('polygon.unit-types.index'))->assertOk()->assertSee('Poradnia')->assertSee('Prefiks: P/')->assertSee('Jednostek: 1');

        $this->post(route('polygon.unit-types.active', ['unitType' => $type->token]), ['active' => 0])->assertSessionHasNoErrors();
        $this->assertFalse($type->refresh()->is_active);
        $this->put(route('polygon.organizations.update', ['organization' => $unit->token]), ['name' => 'Poradnia Kraków', 'unit_type' => $type->token])->assertSessionHasNoErrors();
        $this->assertSame($type->id, $unit->refresh()->unit_type_id);
        $this->post(route('polygon.organizations.store'), ['name' => 'Inna', 'unit_type' => $type->token])->assertNotFound();
        $this->put(route('polygon.organizations.update', ['organization' => $unit->token]), ['name' => 'Poradnia Kraków', 'unit_type' => ''])->assertSessionHasNoErrors();
        $this->assertNull($unit->refresh()->unit_type_id);
    }

    public function test_view_only_accounts_cannot_change_types(): void
    {
        $this->signedIn($this->polygonAccount('Marek', 'member@example.com', ['support']), 'polygon');

        $this->get(route('polygon.unit-types.index'))->assertOk()->assertDontSee('Dodaj typ');
        $this->post(route('polygon.unit-types.store'), ['name' => 'X', 'icon' => 'heart'])->assertForbidden();
    }
}
