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

/**
 * Opakowanie produktu ze źródła RPL: identyfikator opakowania w rejestrze, GTIN (cyfry; pusty — null), opis jednostek,
 * kategoria dostępności i znacznik „skasowane” (takie opakowanie nie trafia do zapisu, więc zostaje wycofane).
 */
final readonly class MedicinalProductPackageQuote
{
    public function __construct(
        public string $sourceId,
        public ?string $gtin,
        public string $description,
        public ?string $availabilityCategory,
        public bool $deleted = false,
    ) {}

    /**
     * GTIN bez spacji i myślników; pusty albo same znaki rozdzielające — null.
     */
    public static function normalizeGtin(?string $gtin): ?string
    {
        $digits = preg_replace('/[\s\-]+/u', '', (string) $gtin) ?? '';

        return $digits === '' ? null : $digits;
    }
}
