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

use RuntimeException;

/**
 * Założenie właściciela odrzucone: strefa pracuje w organizacjach, a organizacji nie podano, albo strefa nie ma roli
 * `owner`.
 */
final class OwnerProvisioningRejected extends RuntimeException
{
    /** Powód: strefa wymaga organizacji. */
    public const string ORGANIZATION_REQUIRED = 'organization_required';

    /** Powód: strefa nie ma roli `owner`. */
    public const string MISSING_ROLE = 'missing_role';

    private function __construct(
        public readonly string $reason,
        string $message,
    ) {
        parent::__construct($message);
    }

    public static function organizationRequired(string $zone): self
    {
        return new self(self::ORGANIZATION_REQUIRED, "Zone [{$zone}] works in organizations: name the organization.");
    }

    public static function missingRole(string $zone): self
    {
        return new self(self::MISSING_ROLE, "Zone [{$zone}] has no owner role.");
    }
}
