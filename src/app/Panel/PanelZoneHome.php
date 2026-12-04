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

use Simplysmart\Polygon\Contracts\ZoneHome;
use Simplysmart\Polygon\Models\ZoneAccount;

/**
 * Strona startowa strefy `polygon` po zalogowaniu (config `zone.home`): pulpit panelu zarządzania.
 */
final readonly class PanelZoneHome implements ZoneHome
{
    public function routeFor(ZoneAccount $account): string
    {
        return PanelNavigation::DASHBOARD;
    }
}
