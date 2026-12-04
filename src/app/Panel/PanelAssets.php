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

namespace Simplysmart\Polygon\Panel;

use Simplysmart\Polygon\Theme\ThemeAssets;

/**
 * Wejścia Vite layoutu panelu zarządzania strefy `polygon` (`polygon::layouts.panel`, `@packageAssets('polygon', …)`).
 */
final class PanelAssets
{
    /** @var list<string> */
    public const array ENTRIES = [
        'resources/scss/polygon/panel.scss',
        ...ThemeAssets::ENTRIES,
        'resources/js/panel.js',
    ];
}
