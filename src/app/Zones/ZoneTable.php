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

namespace Simplysmart\Polygon\Zones;

/**
 * Tabele, które ma każda strefa z logowaniem: `<strefa>_<rodzaj>`.
 */
enum ZoneTable: string
{
    case Accounts = 'accounts';

    case LoginChallenges = 'login_challenges';

    case Sessions = 'sessions';

    case TrustedDevices = 'trusted_devices';

    case TrustedPeripherals = 'trusted_peripherals';

    public function for(string $zone): string
    {
        return $zone . '_' . $this->value;
    }
}
