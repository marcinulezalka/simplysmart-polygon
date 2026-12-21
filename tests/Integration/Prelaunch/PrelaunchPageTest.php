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

namespace Simplysmart\Polygon\Tests\Integration\Prelaunch;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use PHPUnit\Framework\Attributes\DataProvider;
use Simplysmart\Polygon\Consent\ConsentCookie;
use Simplysmart\Polygon\Database\Seeders\HeroOrganizationSeeder;
use Simplysmart\Polygon\Enums\ColorTheme;
use Simplysmart\Polygon\Enums\FontSize;
use Simplysmart\Polygon\Http\Controllers\Prelaunch\SignUpForPrelaunchController;
use Simplysmart\Polygon\Mail\PrelaunchSignUpMail;
use Simplysmart\Polygon\Models\Organization;
use Simplysmart\Polygon\Support\PolygonConfig;
use Simplysmart\Polygon\Theme\ThemeDefaults;
use Simplysmart\Polygon\View\ColorThemePreference;
use Simplysmart\Polygon\View\FontSizePreference;
use Tests\TestCase;

/**
 * Publiczna strona startowa Polygon (`polygon.home`, `public.php`): dostępna bez logowania, z paskiem zgody na cookies
 * i linkami do polityk (`polygon.privacy`, `polygon.cookies`), oraz jej formularz zapisu (`polygon.prelaunch.sign-up`) —
 * walidacja i powiadomienie skrzynki wsparcia (Mail\PrelaunchSignUpMail). RefreshDatabase: organizacja hero niesie
 * domyślny motyw instalacji (Theme\ThemeDefaults).
 */
class PrelaunchPageTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config([PolygonConfig::PUBLIC_SITE => true]);
    }

    public function test_the_page_is_public_and_shows_the_sign_up_form(): void
    {
        $this->app->setLocale('pl');

        $response = $this->get(route('polygon.home'));

        $response->assertOk();
        $response->assertSee('Buduję Twoją');
        $response->assertSee('name="industry"', false);
        $response->assertDontSee('name="apps[]"', false);
        $response->assertSee(route('polygon.prelaunch.sign-up'), false);
        $response->assertSee('data-pg-consent-cookie="' . ConsentCookie::NAME . '"', false);
        $response->assertSee(route('polygon.privacy'), false);
        $response->assertSee(route('polygon.cookies'), false);
        $response->assertSee('data-pg-theme-cookie="' . ColorThemePreference::COOKIE . '"', false);
    }

    public function test_the_page_renders_in_the_font_size_from_the_cookie(): void
    {
        $response = $this->withUnencryptedCookie(FontSizePreference::COOKIE, FontSize::Aaa->value)->get(route('polygon.home'));

        $response->assertSee('data-font-size="' . FontSize::Aaa->value . '"', false);
        $response->assertSee('name="pg-font-size" value="' . FontSize::Aaa->value . '" checked', false);
    }

    /**
     * @return array<string, array{ColorTheme}>
     */
    public static function colorThemes(): array
    {
        return array_combine(
            array_map(static fn(ColorTheme $theme): string => $theme->value, ColorTheme::cases()),
            array_map(static fn(ColorTheme $theme): array => [$theme], ColorTheme::cases()),
        );
    }

    /**
     * Tryb z ciasteczka zaznacza swoją opcję: auto / jasny / ciemny w przełączniku (kontrast „standardowy”), tryby WCAG
     * w oknie „Dostępność” (przełącznik bez zaznaczenia), palety motywu w oknie „Dostępność” (też kontrast
     * „standardowy”, bo paleta nie jest jedną z opcji kontrastu).
     */
    #[DataProvider('colorThemes')]
    public function test_the_page_renders_in_the_theme_from_the_cookie_and_offers_every_theme(ColorTheme $theme): void
    {
        $response = $this->withUnencryptedCookie(ColorThemePreference::COOKIE, $theme->value)->get(route('polygon.home'));
        $isWcag = in_array($theme, [ColorTheme::Wcag, ColorTheme::WcagContrast], true);
        $group = $isWcag ? 'pg-contrast' : ($theme->isPalette() ? 'pg-palette' : 'pg-theme');

        $response->assertSee('data-theme="' . $theme->value . '"', false);
        $response->assertSee('name="' . $group . '" value="' . $theme->value . '" checked', false);

        if (! $isWcag) {
            $response->assertSee('name="pg-contrast" value="standard" checked', false);
        }
    }

    public function test_the_palette_group_hides_when_the_install_default_turns_off_the_switcher(): void
    {
        $this->seed(HeroOrganizationSeeder::class);
        Organization::query()->findOrFail(Organization::HERO_ID)->putDefaultSettings([
            ThemeDefaults::SETTING => [ThemeDefaults::DEFAULT => ColorTheme::Monochrome->value, ThemeDefaults::SHOW_SWITCHER => false],
        ]);

        $response = $this->get(route('polygon.home'));

        $response->assertOk()->assertDontSee('name="pg-palette"', false);
        $response->assertSee('name="pg-contrast"', false);
        $response->assertSee('data-theme="monochrome"', false);
    }

    /**
     * @return array<string, array{string, string}>
     */
    public static function legalDocuments(): array
    {
        return [
            'polityka prywatności' => ['polygon.privacy', 'Polityka prywatności'],
            'polityka cookies' => ['polygon.cookies', 'Polityka cookies'],
        ];
    }

    #[DataProvider('legalDocuments')]
    public function test_legal_documents_are_public_and_name_the_configured_controller(string $route, string $title): void
    {
        $this->app->setLocale('pl');
        config([
            PolygonConfig::PRELAUNCH_CONTROLLER => 'Przykładowa Firma sp. z o.o.',
            PolygonConfig::PRELAUNCH_PRIVACY_EMAIL => 'dane@example.com',
        ]);

        $response = $this->get(route($route));

        $response->assertOk();
        $response->assertSee('<h1 class="pg-prelaunch__article-title" id="pg-legal-title">' . $title . '</h1>', false);
        $response->assertSee('Przykładowa Firma sp. z o.o.');
        $response->assertDontSee('prelaunch.legal.');
    }

    public function test_cookie_policy_lists_polygon_cookies_and_browser_instructions(): void
    {
        $this->app->setLocale('pl');

        $response = $this->get(route('polygon.cookies'));

        $response->assertSee('<code>' . ConsentCookie::NAME . '</code>', false);
        $response->assertSee('id="browser"', false);
        $response->assertSee('https://support.google.com/chrome/answer/95647', false);
        $response->assertDontSee('prelaunch.cookies.');
    }

    public function test_sign_up_notifies_the_support_mailbox(): void
    {
        Mail::fake();

        $response = $this->postJson(route('polygon.prelaunch.sign-up'), [
            'email' => 'visitor@example.com',
            'industry' => 'Medycyna',
        ]);

        $response->assertOk();
        $response->assertJson(['ok' => true]);

        Mail::assertQueued(PrelaunchSignUpMail::class, function (PrelaunchSignUpMail $mail): bool {
            return $mail->hasTo(config()->string(PolygonConfig::PRELAUNCH_NOTIFY_EMAIL))
                && $mail->email === 'visitor@example.com'
                && $mail->industry === 'Medycyna';
        });
    }

    public function test_sign_up_rejects_an_invalid_email(): void
    {
        Mail::fake();

        $response = $this->postJson(route('polygon.prelaunch.sign-up'), ['email' => 'not-an-email']);

        $response->assertStatus(422);
        Mail::assertNothingSent();
    }

    public function test_sign_up_without_industry_notifies_the_support_mailbox(): void
    {
        Mail::fake();

        $response = $this->postJson(route('polygon.prelaunch.sign-up'), ['email' => 'visitor@example.com', 'industry' => '']);

        $response->assertOk();
        Mail::assertQueued(PrelaunchSignUpMail::class, static fn(PrelaunchSignUpMail $mail): bool => $mail->industry === null);
    }

    public function test_sign_up_rejects_a_too_long_industry(): void
    {
        Mail::fake();

        $response = $this->postJson(route('polygon.prelaunch.sign-up'), [
            'email' => 'visitor@example.com',
            'industry' => str_repeat('a', SignUpForPrelaunchController::INDUSTRY_MAX_LENGTH + 1),
        ]);

        $response->assertStatus(422);
        Mail::assertNothingSent();
    }
}
