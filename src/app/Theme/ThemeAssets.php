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

namespace Simplysmart\Polygon\Theme;

use Simplysmart\Polygon\Pinpad\PinpadAssets;

/**
 * Wejścia Vite motywu Material Design 3 strefy `polygon` (`@packageAssets('polygon', ThemeAssets::ENTRIES)`, docs/assety.md
 * → „Motyw Material Design”): logowanie, konto, dokumentacja i strona przed premierą. Strefa z własnym motywem go nie ładuje.
 */
final class ThemeAssets
{
    /** @var list<string> Tokeny M3 i krój Roboto Flex: jasny i ciemny, WCAG, WCAG duży kontrast, Monochrome. */
    public const array THEMES = [
        'resources/scss/polygon/theme.scss',
        'resources/scss/polygon/wcag/theme.scss',
        'resources/scss/polygon/wcag-contrast/theme.scss',
        'resources/scss/polygon/monochrome/theme.scss',
    ];

    /** @var list<string> Komponenty M3 i tokeny. */
    public const array ENTRIES = [
        'resources/scss/polygon/components.scss',
        ...self::THEMES,
    ];

    /** @var list<string> Layout obszaru logowania (layouts/sign-in.blade.php) z klawiaturą PIN-u. */
    public const array SIGN_IN = [
        ...PinpadAssets::ENTRIES,
        'resources/scss/polygon/components.scss',
        'resources/scss/polygon/sign-in.scss',
        ...self::THEMES,
    ];

    /** @var list<string> Publiczna strona dokumentu prawnego w wersjach (views/legal/show.blade.php). */
    public const array DOCUMENT = [
        'resources/scss/polygon/components.scss',
        'resources/scss/polygon/document.scss',
        ...self::THEMES,
    ];

    /** @var list<string> Publiczna strona artykułu (views/articles/show.blade.php). */
    public const array ARTICLE = [
        'resources/scss/polygon/components.scss',
        'resources/scss/polygon/article.scss',
        'resources/scss/polygon/site-footer.scss',
        ...self::THEMES,
    ];

    /** @var list<string> Publiczna strona startowa Polygon (views/prelaunch/show.blade.php, legal.blade.php). */
    public const array PRELAUNCH = [
        'resources/scss/polygon/components.scss',
        'resources/scss/polygon/prelaunch.scss',
        'resources/scss/polygon/site-footer.scss',
        ...self::THEMES,
        'resources/js/prelaunch.js',
    ];
}
