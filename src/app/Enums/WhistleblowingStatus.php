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

namespace Simplysmart\Polygon\Enums;

use Simplysmart\Polygon\Localization\PackageText;

/**
 * Stan zgłoszenia sygnalisty (`whistleblower_reports.status`): przyjęte (czeka na potwierdzenie — 7 dni), potwierdzone,
 * w toku działań następczych i zamknięte (z informacją zwrotną — najpóźniej 3 miesiące od potwierdzenia).
 * Teksty: `enums.whistleblowing_status.<value>`.
 */
enum WhistleblowingStatus: string
{
    case Received = 'received';
    case Acknowledged = 'acknowledged';
    case InProgress = 'in_progress';
    case Closed = 'closed';

    public function label(): string
    {
        return PackageText::get('enums.whistleblowing_status.' . $this->value);
    }
}
