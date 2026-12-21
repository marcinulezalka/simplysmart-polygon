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

namespace Simplysmart\Polygon\Enums;

use Simplysmart\Polygon\Localization\PackageText;

/**
 * Tryb kolorystyczny interfejsu (atrybut `data-theme` na `<html>`, View\ColorThemePreference): automatyczny według
 * systemu (`prefers-color-scheme`, a `prefers-contrast: more` — duży kontrast), jasny, ciemny, WCAG (kontrast co
 * najmniej 4.5:1, AA), WCAG duży kontrast (co najmniej 7:1, AAA) i palety marki (Dopely Palette, przeniesione z
 * `simplysmart/simplo`): każda strefa ma własne arkusze motywów (`theme.scss`, `wcag/theme.scss`,
 * `wcag-contrast/theme.scss`); `monochrome/theme.scss` polygonu działa wszędzie, pozostałe palety (poza
 * `Monochrome`) mają CSS tylko w `simplo` (`resources/css/site.css`, `html[data-theme="…"]`) — tu żyje tylko ich
 * nazwa, etykieta i próbki koloru do panelu „Dostępność”.
 */
enum ColorTheme: string
{
    case Auto = 'auto';
    case Light = 'light';
    case Dark = 'dark';
    case Wcag = 'wcag';
    case WcagContrast = 'wcag-contrast';
    case Monochrome = 'monochrome';
    case Moderngrad = 'moderngrad';
    case CloudNeon = 'cloud-neon';
    case BlueAcid = 'blue-acid';
    case AcidLime = 'acid-lime';
    case NightPurple = 'night-purple';
    case SapphireTension = 'sapphire-tension';
    case OceanSteward = 'ocean-steward';

    public function label(): string
    {
        return PackageText::get('enums.color_theme.' . $this->value);
    }

    /**
     * Czy ta wartość jest paletą marki (panel „Dostępność” ją pokazuje z próbkami koloru, nie z ikoną kontrastu) —
     * wszystko poza trybami podstawowymi (auto/jasny/ciemny/WCAG/WCAG duży kontrast).
     */
    public function isPalette(): bool
    {
        return ! in_array($this, [self::Auto, self::Light, self::Dark, self::Wcag, self::WcagContrast], true);
    }

    /** @return array{0: string, 1: string, 2: string}|null Trzy próbki koloru (hex) tej palety, albo null poza paletami. */
    public function swatches(): ?array
    {
        return match ($this) {
            self::Monochrome => ['#000000', '#9E9E9E', '#FFFFFF'],
            self::Moderngrad => ['#7F00FF', '#E100FF', '#FAF2FF'],
            self::CloudNeon => ['#2563EB', '#FF4FA3', '#F8FAFC'],
            self::BlueAcid => ['#0066FF', '#7A4DFF', '#F2FBFF'],
            self::AcidLime => ['#D7FF00', '#67FFDA', '#09090B'],
            self::NightPurple => ['#D1246F', '#22D3EE', '#160A2A'],
            self::SapphireTension => ['#2E5878', '#5E86A8', '#EEF4F8'],
            self::OceanSteward => ['#3D6A72', '#86B4B9', '#EDF6F3'],
            default => null,
        };
    }
}
