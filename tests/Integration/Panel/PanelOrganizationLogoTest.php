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
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Simplysmart\Polygon\Database\Seeders\CountriesSeeder;
use Simplysmart\Polygon\Database\Seeders\CurrenciesSeeder;
use Simplysmart\Polygon\Database\Seeders\HeroOrganizationSeeder;
use Simplysmart\Polygon\Install\Installer;
use Simplysmart\Polygon\Mail\PinChangedMail;
use Simplysmart\Polygon\Models\Organization;
use Simplysmart\Polygon\Organizations\OrganizationLogo;
use Simplysmart\Polygon\Support\PolygonConfig;
use Simplysmart\Polygon\Tests\Integration\Zones\ZoneTestCase;

/**
 * Logo organizacji w mailach: wysłanie na karcie organizacji (`organizations.manage`), podgląd (`organizations.view`),
 * dziedziczenie przez jednostki bez własnego logo i logo w layoucie maila wysyłanego w imieniu organizacji.
 */
class PanelOrganizationLogoTest extends ZoneTestCase
{
    use PanelAccounts;

    protected function setUp(): void
    {
        parent::setUp();

        config(['app.locale' => 'pl', 'polygon.locale.enabled' => ['pl'], PolygonConfig::ORGANIZATION_LOGO_DISK => 'logos']);
        Storage::fake('logos');
        $this->seed([CurrenciesSeeder::class, CountriesSeeder::class, HeroOrganizationSeeder::class]);
        $this->app->make(Installer::class)->install();
    }

    public function test_the_hero_uploads_previews_and_removes_a_logo(): void
    {
        $this->signedIn($this->support(), 'polygon');
        [$acme, $branch] = $this->organizations();

        $this->get(route('polygon.organizations.show', ['organization' => $acme->token]))->assertOk()->assertSeeText('Organizacja nie ma logo');

        $this->post(route('polygon.organizations.logo.store', ['organization' => $acme->token]), ['logo' => UploadedFile::fake()->image('logo.png', 200, 48)])
            ->assertRedirect(route('polygon.organizations.show', ['organization' => $acme->token]) . '#org-logo')
            ->assertSessionHas('status', 'Logo organizacji Acme zapisane.');

        $this->get(route('polygon.organizations.show', ['organization' => $acme->token]))->assertSee('alt="Logo Acme"', false)->assertSeeText('Usuń logo');
        $this->get(route('polygon.organizations.logo', ['organization' => $acme->token]))->assertOk()->assertHeader('Content-Type', 'image/png');
        $this->get(route('polygon.organizations.show', ['organization' => $branch->token]))->assertSeeText('maile pokazują logo organizacji Acme');

        $this->post(route('polygon.organizations.logo.store', ['organization' => $acme->token]), ['logo' => UploadedFile::fake()->image('logo.webp')])->assertSessionHasErrors('logo');
        $this->post(route('polygon.organizations.logo.store', ['organization' => $acme->token]), ['logo' => UploadedFile::fake()->image('big.png')->size(OrganizationLogo::MAX_KILOBYTES + 1)])->assertSessionHasErrors('logo');

        $this->delete(route('polygon.organizations.logo.destroy', ['organization' => $acme->token]))->assertSessionHas('status', 'Logo organizacji Acme usunięte.');
        $this->assertSame([], Storage::disk('logos')->allFiles());
        $this->get(route('polygon.organizations.logo', ['organization' => $acme->token]))->assertNotFound();
    }

    public function test_viewers_cannot_change_the_logo(): void
    {
        [$acme] = $this->organizations();
        $this->signedIn($this->polygonAccount(), 'polygon');

        $this->post(route('polygon.organizations.logo.store', ['organization' => $acme->token]), ['logo' => UploadedFile::fake()->image('logo.png')])->assertForbidden();
        $this->get(route('polygon.organizations.logo', ['organization' => $acme->token]))->assertForbidden();
    }

    public function test_mails_on_behalf_of_an_organization_carry_its_logo(): void
    {
        [$acme, $branch] = $this->organizations();
        $this->app->make(OrganizationLogo::class)->store($acme, UploadedFile::fake()->image('logo.png', 200, 48));
        $mail = static fn(): PinChangedMail => new PinChangedMail('polygon', 'Anna', CarbonImmutable::now());

        $this->assertStringContainsString('<img src="data:image/png;base64,', $mail()->forOrganization($branch)->render());
        $this->assertStringContainsString('alt="Acme"', $mail()->forOrganization($acme->id)->render());
        $this->assertStringNotContainsString('<img', $mail()->render());
    }

    /**
     * @return array{Organization, Organization}
     */
    private function organizations(): array
    {
        $acme = (new Organization())->forceFill(['name' => 'Acme', 'is_active' => true, 'parent_id' => Organization::HERO_ID]);
        $acme->save();
        $branch = (new Organization())->forceFill(['name' => 'Acme Kraków', 'is_active' => true, 'parent_id' => $acme->id]);
        $branch->save();

        return [$acme, $branch];
    }
}
