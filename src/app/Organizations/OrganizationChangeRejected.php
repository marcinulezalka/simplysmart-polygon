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

namespace Simplysmart\Polygon\Organizations;

use RuntimeException;

/**
 * Zmiana organizacji odrzucona: cykl w drzewie, nieaktywna organizacja nadrzędna, departament w złym miejscu albo
 * zmiana organizacji hero, której nie wolno wyłączyć ani przenieść.
 */
final class OrganizationChangeRejected extends RuntimeException
{
    public static function because(string $reason): self
    {
        return new self("Organization change rejected: {$reason}");
    }
}
