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

namespace Simplysmart\Polygon\Permissions;

/**
 * Wynik synchronizacji uprawnień i ról jednej strefy (ZonePermissionSync): wpisy założone, przywrócone (usunięte
 * miękko, a obecne w plikach) i spoza plików (usunięte miękko przy `prune`). Wpisy w postaci `permission:<nazwa>`
 * albo `role:<nazwa>`.
 */
final class ZonePermissionSyncReport
{
    /** @var list<string> */
    public array $created = [];

    /** @var list<string> */
    public array $restored = [];

    /** @var list<string> */
    public array $stale = [];

    public function __construct(
        public readonly string $zone,
        public readonly bool $pruned,
    ) {}
}
