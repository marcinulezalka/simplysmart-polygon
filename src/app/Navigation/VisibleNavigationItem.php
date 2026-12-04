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

namespace Simplysmart\Polygon\Navigation;

/**
 * Pozycja nawigacji widoczna dla konta (ZoneNavigation): adres trasy i czy to bieżąca sekcja.
 */
final readonly class VisibleNavigationItem
{
    public function __construct(
        public NavigationItem $item,
        public string $url,
        public bool $current,
    ) {}
}
