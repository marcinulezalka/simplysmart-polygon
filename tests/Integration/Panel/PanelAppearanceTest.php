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

use Simplysmart\Polygon\Database\Seeders\HeroOrganizationSeeder;
use Simplysmart\Polygon\Enums\ColorTheme;
use Simplysmart\Polygon\Enums\FontSize;
use Simplysmart\Polygon\Install\Installer;
use Simplysmart\Polygon\Profile\AccountAppearance;
use Simplysmart\Polygon\Tests\Integration\Zones\ZoneTestCase;
use Simplysmart\Polygon\View\ColorThemePreference;
use Simplysmart\Polygon\View\FontSizePreference;

/**
 * Wygląd zapisany na koncie (`account.appearance`): przełączniki w górnym pasku (JSON) i formularz profilu zapisują tryb
 * kolorów i rozmiar tekstu, które po zalogowaniu mają pierwszeństwo przed ciasteczkami; usunięcie przywraca ciasteczka.
 */
class PanelAppearanceTest extends ZoneTestCase
{
    use PanelAccounts;

    protected function setUp(): void
    {
        parent::setUp();

        config(['app.locale' => 'pl', 'polygon.locale.enabled' => ['pl']]);
        $this->seed(HeroOrganizationSeeder::class);
        $this->app->make(Installer::class)->install();
    }

    public function test_the_switches_save_the_appearance_on_the_account(): void
    {
        $account = $this->polygonAccount('Anna Nowak', 'anna@example.com');
        $this->signedIn($account, 'polygon');

        $this->get(route('polygon.dashboard'))->assertSee('data-pg-appearance-url="' . route('polygon.account.appearance') . '"', false);

        $this->putJson(route('polygon.account.appearance'), ['theme' => 'dark'])->assertNoContent();
        $this->putJson(route('polygon.account.appearance'), ['font_size' => 'aaa'])->assertNoContent();
        $this->putJson(route('polygon.account.appearance'), ['theme' => 'neon'])->assertUnprocessable();

        $account->refresh();
        $appearance = $this->app->make(AccountAppearance::class);
        $this->assertSame(ColorTheme::Dark, $appearance->theme($account));
        $this->assertSame(FontSize::Aaa, $appearance->fontSize($account));

        $this->withUnencryptedCookies([ColorThemePreference::COOKIE => 'light', FontSizePreference::COOKIE => 'a'])
            ->get(route('polygon.dashboard'))
            ->assertSee('data-theme="dark" data-font-size="aaa"', false);
    }

    public function test_the_profile_form_saves_and_resets_the_appearance(): void
    {
        $account = $this->polygonAccount('Anna Nowak', 'anna@example.com');
        $this->signedIn($account, 'polygon');

        $this->from(route('polygon.account.profile'))
            ->put(route('polygon.account.appearance'), ['theme' => 'wcag', 'font_size' => 'aa'])
            ->assertRedirect(route('polygon.account.profile'))
            ->assertSessionHas('status', 'Wygląd zapisany.');

        $this->get(route('polygon.account.profile'))->assertSee('value="wcag" selected', false)->assertSee('form="profile-appearance-reset"', false);

        $this->from(route('polygon.account.profile'))->delete(route('polygon.account.appearance.reset'))->assertRedirect(route('polygon.account.profile'));
        $this->assertNull($account->refresh()->defaultSetting(AccountAppearance::SETTING));

        $this->withUnencryptedCookies([ColorThemePreference::COOKIE => 'light'])->get(route('polygon.dashboard'))->assertSee('data-theme="light"', false);
    }

    public function test_guests_cannot_save_an_appearance(): void
    {
        $this->putJson(route('polygon.account.appearance'), ['theme' => 'dark'])->assertUnauthorized();
    }
}
