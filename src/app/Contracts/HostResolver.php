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

namespace Simplysmart\Polygon\Contracts;

/**
 * Adresy IP nazwy hosta (DNS i /etc/hosts) — źródło Security\PublicHost; testy podstawiają stałe adresy.
 */
interface HostResolver
{
    /**
     * Adresy IPv4 i IPv6 hosta; pusta lista, gdy nazwa się nie rozwiązuje.
     *
     * @return list<string>
     */
    public function addresses(string $host): array;
}
