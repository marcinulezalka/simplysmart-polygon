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

namespace Simplysmart\Polygon\Icd;

use RuntimeException;

/**
 * Centrum e-Zdrowia nie odpowiedziało albo odpowiedziało nieoczekiwanie (brak połączenia, błąd serwera, zły format
 * odpowiedzi).
 */
final class IcdUnavailable extends RuntimeException
{
    public static function because(string $reason): self
    {
        return new self("ICD-10 source unavailable: {$reason}");
    }
}
