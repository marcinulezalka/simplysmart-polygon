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

use Simplysmart\Polygon\Contracts\CurrentAccount;
use Simplysmart\Polygon\Contracts\CurrentZone;
use Simplysmart\Polygon\Models\ZoneAccount;
use Simplysmart\Polygon\Permissions\PermissionCoverage;
use Simplysmart\Polygon\Permissions\RoutePermissions;
use Simplysmart\Polygon\Zones\PolygonPermission;
use Simplysmart\Polygon\Zones\ZoneDefinition;

/**
 * Czy zalogowany administrator może zmienić konto (akcje na koncie): nigdy własne, a konto innego administratora
 * (strefa `polygon`) tylko z `users.manage` i wszystkimi jego uprawnieniami (bez eskalacji). Konta innych stref nie
 * podlegają tej regule — wystarcza uprawnienie trasy (`accounts.manage`).
 */
final readonly class AdministratorGuard
{
    public function __construct(
        private CurrentZone $zone,
        private CurrentAccount $account,
        private PermissionCoverage $coverage,
    ) {}

    public function isOwnAccount(ZoneAccount $account): bool
    {
        return $account->is($this->account->require());
    }

    public function mayChange(ZoneDefinition $zone, ZoneAccount $account): bool
    {
        if ($this->isOwnAccount($account)) {
            return false;
        }

        $current = $this->zone->get();

        if ($zone->name !== $current->name) {
            return true;
        }

        $admin = $this->account->require();

        return RoutePermissions::grants($admin, $current->guard, [PolygonPermission::UsersManage->value])
            && $this->coverage->covers($admin, $current->guard, $this->coverage->of($account, null), null);
    }
}
