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

namespace Simplysmart\Polygon\Tests\Integration\Assets;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Simplysmart\Polygon\Database\Seeders\HeroOrganizationSeeder;
use Simplysmart\Polygon\Enums\ColorTheme;
use Simplysmart\Polygon\Models\Organization;
use Simplysmart\Polygon\Theme\ThemeDefaults;
use Simplysmart\Polygon\View\ColorThemePreference;
use Tests\TestCase;

/**
 * Tryb kolorystyczny z ciasteczka `polygon_theme` (View\ColorThemePreference): wartość zapisana przez skrypt strefy
 * (bez szyfrowania) przechodzi przez EncryptCookies, nieznana wartość albo brak ciasteczka wraca do domyślnego motywu
 * instalacji (Theme\ThemeDefaults; bez niego — tryb automatyczny).
 */
class ColorThemePreferenceTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Route::middleware('web')->get('/_theme', static fn(ColorThemePreference $theme): string => $theme->current()->value);
    }

    public function test_a_plain_cookie_selects_the_theme(): void
    {
        foreach (ColorTheme::cases() as $theme) {
            $this->withUnencryptedCookie(ColorThemePreference::COOKIE, $theme->value)->get('/_theme')->assertOk()->assertSeeText($theme->value);
        }
    }

    public function test_an_unknown_or_missing_cookie_means_auto_without_an_install_default(): void
    {
        $this->withUnencryptedCookie(ColorThemePreference::COOKIE, 'neon')->get('/_theme')->assertSeeText(ColorTheme::Auto->value);
        $this->get('/_theme')->assertSeeText(ColorTheme::Auto->value);
    }

    public function test_an_unknown_or_missing_cookie_falls_back_to_the_install_default_theme(): void
    {
        $this->seed(HeroOrganizationSeeder::class);
        Organization::query()->findOrFail(Organization::HERO_ID)->putDefaultSettings([
            ThemeDefaults::SETTING => [ThemeDefaults::DEFAULT => ColorTheme::Monochrome->value],
        ]);

        $this->withUnencryptedCookie(ColorThemePreference::COOKIE, 'neon')->get('/_theme')->assertSeeText(ColorTheme::Monochrome->value);
        $this->get('/_theme')->assertSeeText(ColorTheme::Monochrome->value);
    }

    public function test_every_theme_has_a_label(): void
    {
        foreach (ColorTheme::cases() as $theme) {
            $this->assertStringNotContainsString('enums.', $theme->label());
        }
    }
}
