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

namespace Simplysmart\Polygon\MedicinalProducts;

use RuntimeException;

/**
 * Rejestr Produktów Leczniczych nie odpowiedział albo odpowiedział nieoczekiwanie (brak połączenia, błąd serwera,
 * zły format pliku).
 */
final class MedicinalProductsUnavailable extends RuntimeException
{
    public static function because(string $reason): self
    {
        return new self("Medicinal products register unavailable: {$reason}");
    }
}
