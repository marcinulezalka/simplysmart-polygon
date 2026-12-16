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

/**
 * Ikony strefy `polygon` w <head> (public/ paczki, views/partials/favicons.blade.php): SVG, PNG 32 px i ikona ekranu
 * głównego iOS — błyskawica na zaokrąglonym kwadracie w kolorze --md-sys-color-primary (resources/scss/polygon/theme.scss).
 */
final class FaviconAssets
{
    /**
     * @var array<string, array{rel: string, type: string, sizes?: string}>
     */
    public const array FAVICONS = [
        'favicon.svg' => ['rel' => 'icon', 'type' => 'image/svg+xml'],
        'favicon-32.png' => ['rel' => 'icon', 'type' => 'image/png', 'sizes' => '32x32'],
        'apple-touch-icon.png' => ['rel' => 'apple-touch-icon', 'type' => 'image/png', 'sizes' => '180x180'],
    ];
}
