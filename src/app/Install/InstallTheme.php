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

namespace Simplysmart\Polygon\Install;

use Simplysmart\Polygon\Enums\ColorTheme;

/**
 * Sekcja `theme` pliku instalacji po walidacji (`Theme\ThemeDefaults`, `ThemeInstaller`): domyślny motyw instalacji
 * i czy pokazywać przełącznik palety motywu gościom i kontom bez własnego wyglądu.
 */
final readonly class InstallTheme
{
    public function __construct(
        public ColorTheme $default,
        public bool $showSwitcher,
    ) {}
}
