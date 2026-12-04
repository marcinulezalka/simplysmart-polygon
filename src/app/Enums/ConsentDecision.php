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

use Simplysmart\Polygon\Contracts\HasLabel;
use Simplysmart\Polygon\Localization\PackageText;

/**
 * Decyzja w pasku albo oknie zgody na cookies: akceptacja wszystkich kategorii, odrzucenie (tylko niezbędne) albo własny
 * wybór w „Ustawieniach cookies” (Consent\ConsentRegistry).
 */
enum ConsentDecision: string implements HasLabel
{
    case Accepted = 'accepted';
    case Rejected = 'rejected';
    case Customized = 'customized';

    public function label(): string
    {
        return PackageText::get('enums.consent_decision.' . $this->value);
    }
}
