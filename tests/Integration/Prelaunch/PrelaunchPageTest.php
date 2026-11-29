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

use Illuminate\Support\Facades\Mail;
use PHPUnit\Framework\Attributes\DataProvider;
use Simplysmart\Polygon\Consent\ConsentCookie;
use Simplysmart\Polygon\Enums\ColorTheme;
use Simplysmart\Polygon\Enums\FontSize;
use Simplysmart\Polygon\Mail\PrelaunchSignUpMail;
use Simplysmart\Polygon\Support\PolygonConfig;
use Simplysmart\Polygon\View\ColorThemePreference;
use Simplysmart\Polygon\View\FontSizePreference;
use Tests\TestCase;

/**
 * Publiczna strona startowa Polygon (`polygon.home`, `public.php`): dostępna bez logowania, z paskiem zgody na cookies
 * i linkami do polityk (`polygon.privacy`, `polygon.cookies`), oraz jej formularz zapisu (`polygon.prelaunch.sign-up`) —
 * walidacja i powiadomienie skrzynki wsparcia (Mail\PrelaunchSignUpMail).
 */
class PrelaunchPageTest extends TestCase
{
    public function test_the_page_is_public_and_shows_the_sign_up_form(): void
    {
        $this->app->setLocale('pl');

        $response = $this->get(route('polygon.home'));

        $response->assertOk();
        $response->assertSee('Buduję Twoją');
        $response->assertSee('SimplyQ');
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
     * w oknie „Dostępność” (przełącznik bez zaznaczenia).
     */
    #[DataProvider('colorThemes')]
    public function test_the_page_renders_in_the_theme_from_the_cookie_and_offers_every_theme(ColorTheme $theme): void
    {
        $response = $this->withUnencryptedCookie(ColorThemePreference::COOKIE, $theme->value)->get(route('polygon.home'));
        $isWcag = in_array($theme, [ColorTheme::Wcag, ColorTheme::WcagContrast], true);

        $response->assertSee('data-theme="' . $theme->value . '"', false);
        $response->assertSee('name="' . ($isWcag ? 'pg-contrast' : 'pg-theme') . '" value="' . $theme->value . '" checked', false);

        if (! $isWcag) {
            $response->assertSee('name="pg-contrast" value="standard" checked', false);
        }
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
            'apps' => ['simplyQ', 'planner'],
        ]);

        $response->assertOk();
        $response->assertJson(['ok' => true]);

        Mail::assertQueued(PrelaunchSignUpMail::class, function (PrelaunchSignUpMail $mail): bool {
            return $mail->hasTo(config()->string(PolygonConfig::PRELAUNCH_NOTIFY_EMAIL))
                && $mail->email === 'visitor@example.com'
                && $mail->apps === ['SimplyQ', 'Planer produkcyjny'];
        });
    }

    public function test_sign_up_rejects_an_invalid_email(): void
    {
        Mail::fake();

        $response = $this->postJson(route('polygon.prelaunch.sign-up'), ['email' => 'not-an-email']);

        $response->assertStatus(422);
        Mail::assertNothingSent();
    }

    public function test_sign_up_rejects_an_unknown_app(): void
    {
        Mail::fake();

        $response = $this->postJson(route('polygon.prelaunch.sign-up'), [
            'email' => 'visitor@example.com',
            'apps' => ['not-a-real-app'],
        ]);

        $response->assertStatus(422);
        Mail::assertNothingSent();
    }
}
