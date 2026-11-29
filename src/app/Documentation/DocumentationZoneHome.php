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

namespace Simplysmart\Polygon\Documentation;

use Simplysmart\Polygon\Contracts\ZoneHome;
use Simplysmart\Polygon\Http\DocumentationRoutes;
use Simplysmart\Polygon\Models\ZoneAccount;

/**
 * Strona startowa strefy `polygon` po zalogowaniu (config `zone.home`): Docs — Wiki i Preview zostają dostępne z
 * zakładek layoutu dokumentacji.
 */
final readonly class DocumentationZoneHome implements ZoneHome
{
    public function routeFor(ZoneAccount $account): string
    {
        return DocumentationRoutes::showName(DocumentationSystem::Docs);
    }
}
