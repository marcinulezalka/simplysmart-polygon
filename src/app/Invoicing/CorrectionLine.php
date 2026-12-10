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

namespace Simplysmart\Polygon\Invoicing;

/**
 * Pozycja korekty częściowej: pozycja faktury korygowanej (id) oraz zdejmowana ilość i kwota brutto (liczby
 * dziesiętne nieujemne; ilość 0 — korekta samej kwoty, np. obniżka ceny).
 */
final readonly class CorrectionLine
{
    public function __construct(
        public int $itemId,
        public string $quantity,
        public string $gross,
    ) {}
}
