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

namespace Simplysmart\Polygon\Tests\Theme;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Simplysmart\Polygon\Enums\ColorTheme;
use Simplysmart\Polygon\Theme\ThemeTokens;

/**
 * Motyw Material Design 3 strefy `polygon`: komplet tokenów w każdym trybie i kontrast WCAG 2.2 każdego trybu — jasny i
 * ciemny co najmniej AA (4.5:1), `wcag` AA z wyraźniejszymi obrysami, `wcag-contrast` AAA (7:1) (docs/assety.md →
 * „Motyw Material Design”).
 */
final class ThemeTokensTest extends TestCase
{
    /** Kontrast obrysów kontrolek i obrysu fokusu (WCAG 1.4.11, 2.4.13). */
    private const float CONTROL_RATIO = 3.0;

    /** Powierzchnie, na których stoją treść, kontrolki i obrys fokusu. */
    private const array SURFACES = [
        '--md-sys-color-surface',
        '--md-sys-color-surface-bright',
        '--md-sys-color-surface-container-lowest',
        '--md-sys-color-surface-container-low',
        '--md-sys-color-surface-container',
        '--md-sys-color-surface-container-high',
        '--md-sys-color-surface-container-highest',
    ];

    /** Kolory treści stojące na powierzchniach (tekst, ikony, przyciski tekstowe, kolory znaczeniowe). */
    private const array ON_SURFACES = [
        '--md-sys-color-on-surface',
        '--md-sys-color-on-surface-variant',
        '--md-sys-color-primary',
        '--md-sys-color-error',
        '--md-sys-color-success',
        '--md-sys-color-warning',
        '--md-sys-color-info',
    ];

    /** Pary rola => tło roli (przyciski, kontenery, odznaki, snackbar). */
    private const array ROLE_PAIRS = [
        '--md-sys-color-on-primary' => '--md-sys-color-primary',
        '--md-sys-color-on-primary-container' => '--md-sys-color-primary-container',
        '--md-sys-color-on-secondary' => '--md-sys-color-secondary',
        '--md-sys-color-on-secondary-container' => '--md-sys-color-secondary-container',
        '--md-sys-color-on-tertiary' => '--md-sys-color-tertiary',
        '--md-sys-color-on-tertiary-container' => '--md-sys-color-tertiary-container',
        '--md-sys-color-on-error' => '--md-sys-color-error',
        '--md-sys-color-on-error-container' => '--md-sys-color-error-container',
        '--md-sys-color-on-success' => '--md-sys-color-success',
        '--md-sys-color-on-success-container' => '--md-sys-color-success-container',
        '--md-sys-color-on-warning' => '--md-sys-color-warning',
        '--md-sys-color-on-warning-container' => '--md-sys-color-warning-container',
        '--md-sys-color-on-info' => '--md-sys-color-info',
        '--md-sys-color-on-info-container' => '--md-sys-color-info-container',
        '--md-sys-color-inverse-on-surface' => '--md-sys-color-inverse-surface',
        '--md-sys-color-inverse-primary' => '--md-sys-color-inverse-surface',
    ];

    /**
     * @return array<string, array{ColorTheme, float, list<string>}> Tryb, minimalny kontrast tekstu, obrysy z kontrastem 3:1.
     */
    public static function modes(): array
    {
        $outline = ['--md-sys-color-outline', '--md-sys-color-focus-ring'];
        $strict = [...$outline, '--md-sys-color-outline-variant'];

        return [
            'light' => [ColorTheme::Light, 4.5, $outline],
            'dark' => [ColorTheme::Dark, 4.5, $outline],
            'wcag' => [ColorTheme::Wcag, 4.5, $strict],
            'wcag-contrast' => [ColorTheme::WcagContrast, 7.0, $strict],
            'monochrome' => [ColorTheme::Monochrome, 4.5, $outline],
        ];
    }

    #[Test]
    public function every_mode_defines_the_same_tokens(): void
    {
        $tokens = new ThemeTokens();

        $this->assertSame([ColorTheme::Light, ColorTheme::Dark, ColorTheme::Wcag, ColorTheme::WcagContrast, ColorTheme::Monochrome], $tokens->modes());
        $this->assertArrayHasKey('--md-sys-shape-corner-full', $tokens->base());
        $this->assertArrayHasKey('--md-sys-typescale-body-large', $tokens->base());

        foreach ($tokens->modes() as $mode) {
            $this->assertSame(array_keys($tokens->of(ColorTheme::Light)), array_keys($tokens->of($mode)), $mode->value);
        }
    }

    /**
     * @param list<string> $outlines
     */
    #[Test]
    #[DataProvider('modes')]
    public function every_mode_keeps_its_contrast(ColorTheme $mode, float $minimum, array $outlines): void
    {
        $colors = (new ThemeTokens())->of($mode);
        $failed = [];
        $check = function (string $front, string $back, float $required) use ($colors, &$failed): void {
            $ratio = $this->contrast($colors[$front], $colors[$back]);

            if ($ratio < $required) {
                $failed[] = sprintf('%s / %s: %.2f < %.1f', $front, $back, $ratio, $required);
            }
        };

        foreach (self::SURFACES as $surface) {
            foreach (self::ON_SURFACES as $text) {
                $check($text, $surface, $minimum);
            }

            foreach ($outlines as $outline) {
                $check($outline, $surface, self::CONTROL_RATIO);
            }
        }

        foreach (self::ROLE_PAIRS as $text => $background) {
            $check($text, $background, $minimum);
        }

        $this->assertSame([], $failed);
    }

    private function contrast(string $first, string $second): float
    {
        $levels = [$this->luminance($first), $this->luminance($second)];

        return (max($levels) + 0.05) / (min($levels) + 0.05);
    }

    private function luminance(string $color): float
    {
        $this->assertMatchesRegularExpression('/^#(?:[0-9a-f]{3}|[0-9a-f]{6})$/', $color);
        $hex = substr($color, 1);
        $digits = strlen($hex) === 3 ? (string) preg_replace('/./', '$0$0', $hex) : $hex;
        $channels = array_map(static function (string $channel): float {
            $value = hexdec($channel) / 255;

            return $value <= 0.04045 ? $value / 12.92 : (($value + 0.055) / 1.055) ** 2.4;
        }, str_split($digits, 2));

        return 0.2126 * $channels[0] + 0.7152 * $channels[1] + 0.0722 * $channels[2];
    }
}
