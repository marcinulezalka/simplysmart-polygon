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

namespace Simplysmart\Polygon\Providers;

namespace Simplysmart\Polygon\Providers;

use Illuminate\Config\Repository;
use Simplysmart\Polygon\Support\PolygonConfig;
use Simplysmart\Polygon\Zones\PolygonZone;
use Simplysmart\Polygon\Zones\ZoneServiceProvider;

/**
 * Strefa `polygon` (config `polygon.zone`): guard i provider kont `polygon_accounts` dopisane do config/auth przez
 * mechanizm stref, jak każda strefa paczki; trasy w `routes/` — strona startowa przed premierą (`public.php`) i panel
 * zarządzania (`zone.php`, docs/panel.md).
 */
final class PolygonZoneServiceProvider extends ZoneServiceProvider
{
    protected function routeNamePrefix(): string
    {
        return PolygonZone::NAME;
    }

    protected function zoneConfig(): array
    {
        return $this->app->make(Repository::class)->array(PolygonConfig::ZONE, []);
    }

    protected function routesPath(): string
    {
        return PolygonServiceProvider::ROOT . '/routes';
    }
}
