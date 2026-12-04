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
use Simplysmart\Polygon\Organizations\OrganizationUnitTypeData;
use Simplysmart\Polygon\Organizations\OrganizationUnitTypeManagement;
use Simplysmart\Polygon\Panel\Setup\SetupProgress;
use Simplysmart\Polygon\Panel\Setup\SetupStep;
use Simplysmart\Polygon\Tests\Integration\Zones\ZoneTestCase;

/**
 * Lista konfiguracji systemu na pulpicie: stan zadań z danych (bez zapisanego postępu) i zadania tylko z sekcji, które
 * konto może otworzyć.
 */
class PanelSetupTest extends ZoneTestCase
{
    use PanelAccounts;

    protected function setUp(): void
    {
        parent::setUp();

        config(['app.locale' => 'pl', 'polygon.locale.enabled' => ['pl']]);
        $this->seed([CurrenciesSeeder::class, CountriesSeeder::class, HeroOrganizationSeeder::class]);
        $this->app->make(Installer::class)->install();
    }

    public function test_steps_follow_the_data(): void
    {
        $progress = $this->app->make(SetupProgress::class);
        $this->assertTrue($progress->done(SetupStep::Installation));
        $this->assertFalse($progress->done(SetupStep::Administrators));
        $this->assertFalse($progress->done(SetupStep::Organizations));
        $this->assertTrue($progress->done(SetupStep::DictionaryUpdates));

        $this->polygonAccount('Ola', 'ola@example.com', ['support']);
        $this->app->make(OrganizationManagement::class)->create(new OrganizationData('Acme'));
        $this->app->make(OrganizationUnitTypeManagement::class)->create(new OrganizationUnitTypeData('Filia'));

        $this->assertTrue($progress->done(SetupStep::Administrators));
        $this->assertTrue($progress->done(SetupStep::Organizations));
        $this->assertTrue($progress->done(SetupStep::UnitTypes));
    }

    public function test_the_dashboard_shows_the_steps_the_account_can_open(): void
    {
        $this->signedIn($this->support(), 'polygon');
        $this->get(route('polygon.dashboard'))->assertOk()
            ->assertSee('Konfiguracja systemu')->assertSee('Instalacja systemu')->assertSee('Dokumenty prawne')->assertSee('Zrobione');

        $this->signedIn($this->polygonAccount(), 'polygon');
        $this->get(route('polygon.dashboard'))->assertOk()
            ->assertSee('Konfiguracja systemu')->assertSee('Wszystko gotowe (1 z 1)')->assertDontSee('Stawki VAT');
    }
}
