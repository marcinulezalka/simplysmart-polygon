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
 * Pozycja nawigacji strefy: trasa strefy bez prefiksu (np. `organizations.index`), etykieta, krótki opis (karta
 * pulpitu), ikona (View\IconPaths) i grupa. Czy konto ją widzi, rozstrzyga ZoneNavigation — po istnieniu trasy
 * i jej uprawnieniach, więc pozycja nie powtarza uprawnień trasy.
 */
final readonly class NavigationItem
{
    public function __construct(
        public string $route,
        public string $label,
        public string $icon,
        public string $group,
        public string $description = '',
    ) {}
}
