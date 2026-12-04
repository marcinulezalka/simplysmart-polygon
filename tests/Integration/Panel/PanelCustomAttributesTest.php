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

use Simplysmart\Polygon\Attributes\CustomAttribute;
use Simplysmart\Polygon\Attributes\CustomAttributes;
use Simplysmart\Polygon\Database\Seeders\CountriesSeeder;
use Simplysmart\Polygon\Database\Seeders\CurrenciesSeeder;
use Simplysmart\Polygon\Database\Seeders\HeroOrganizationSeeder;
use Simplysmart\Polygon\Install\Installer;
use Simplysmart\Polygon\Models\Organization;
use Simplysmart\Polygon\Tests\Integration\Zones\ZoneTestCase;

/**
 * Pola dodatkowe rekordu (Attributes\CustomAttributes, <x-polygon::attributes-editor>) na karcie organizacji: zapis
 * w kolejności wierszy, pomijanie wierszy bez nazwy, usunięcie wszystkich, podgląd bez `organizations.manage` i inne
 * klucze `json_attributes` bez zmian.
 */
class PanelCustomAttributesTest extends ZoneTestCase
{
    use PanelAccounts;

    protected function setUp(): void
    {
        parent::setUp();

        config(['app.locale' => 'pl', 'polygon.locale.enabled' => ['pl']]);
        $this->seed([CurrenciesSeeder::class, CountriesSeeder::class, HeroOrganizationSeeder::class]);
        $this->app->make(Installer::class)->install();
    }

    public function test_the_organization_card_saves_additional_fields(): void
    {
        $this->signedIn($this->support(), 'polygon');
        $acme = (new Organization())->forceFill(['name' => 'Acme', 'is_active' => true, 'parent_id' => Organization::HERO_ID]);
        $acme->save();
        $acme->putJsonAttributes(['system' => 'keep']);
        $url = route('polygon.organizations.update', ['organization' => $acme->token]);

        $this->put($url, ['name' => 'Acme', 'custom_attributes' => ['default' => [
            ['group' => ' Umowa ', 'name' => 'Numer', 'value' => 'U/1/2026'],
            ['group' => '', 'name' => '', 'value' => 'bez nazwy'],
            ['group' => '', 'name' => 'Opiekun', 'value' => ''],
        ]]])->assertSessionHasNoErrors();

        $acme->refresh();
        $this->assertEquals([new CustomAttribute('Umowa', 'Numer', 'U/1/2026'), new CustomAttribute(null, 'Opiekun', null)], $this->attributes()->of($acme));
        $this->assertSame('keep', $acme->jsonAttribute('system'));

        $this->get(route('polygon.organizations.show', ['organization' => $acme->token]))
            ->assertSee('name="custom_attributes[default][0][name]" value="Numer"', false)
            ->assertSee('name="custom_attributes[default][2][name]" value=""', false)
            ->assertSee('data-pg-attributes-template', false);

        $this->put($url, ['name' => 'Acme'])->assertSessionHasNoErrors();
        $this->assertCount(2, $this->attributes()->of($acme->refresh()));

        $this->put($url, ['name' => 'Acme', 'custom_attributes' => ['default' => '']])->assertSessionHasNoErrors();
        $acme->refresh();
        $this->assertSame([], $this->attributes()->of($acme));
        $this->assertNull($acme->jsonAttribute(CustomAttributes::KEY));
        $this->assertSame('keep', $acme->jsonAttribute('system'));

        $this->put($url, ['name' => 'Acme', 'custom_attributes' => ['default' => [['name' => str_repeat('x', CustomAttributes::NAME_MAX + 1)]]]])
            ->assertSessionHasErrors('custom_attributes.default.0.name');
    }

    public function test_viewers_see_a_read_only_list(): void
    {
        $acme = (new Organization())->forceFill(['name' => 'Acme', 'is_active' => true, 'parent_id' => Organization::HERO_ID]);
        $acme->save();
        $this->attributes()->save($acme, ['default' => [new CustomAttribute('Umowa', 'Numer', 'U/1/2026')]]);
        $this->signedIn($this->polygonAccount('Gość', 'guest@example.com', ['support']), 'polygon');

        $this->get(route('polygon.organizations.show', ['organization' => $acme->token]))
            ->assertOk()
            ->assertSee('<span class="pg-attributes__group">Umowa · </span>Numer', false)
            ->assertDontSee('data-pg-attributes-template', false);
    }

    public function test_sections_are_stored_apart_and_unknown_keys_are_skipped(): void
    {
        $sections = CustomAttributes::fromInput(['address' => [['name' => 'Piętro', 'value' => '3']], 'Bad Key' => [['name' => 'x']], 'contact' => '']);

        $this->assertSame(['address', 'contact'], array_keys($sections));
        $this->assertSame([], $sections['contact']);
        $this->assertSame([], CustomAttributes::fromInput(null));
    }

    private function attributes(): CustomAttributes
    {
        return $this->app->make(CustomAttributes::class);
    }
}
