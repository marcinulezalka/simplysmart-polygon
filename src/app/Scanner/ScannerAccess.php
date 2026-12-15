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

namespace Simplysmart\Polygon\Scanner;

use Illuminate\Http\Request;
use Simplysmart\Polygon\Auth\Devices\CurrentStation;
use Simplysmart\Polygon\Auth\Devices\TrustedPeripheralRecord;
use Simplysmart\Polygon\Contracts\TrustedPeripheralRepository;
use Simplysmart\Polygon\Enums\PeripheralKind;

/**
 * Kamery, które skaner dokumentów może uruchomić w tej przeglądarce: zatwierdzone kamery bieżącej stacji
 * (Auth\Devices\CurrentStation). Przeglądarka, która nie jest stacją, albo stacja bez zatwierdzonej kamery — pusta lista
 * (skaner się nie uruchamia, a jego trasa odmawia).
 */
final readonly class ScannerAccess
{
    public function __construct(
        private CurrentStation $station,
        private TrustedPeripheralRepository $peripherals,
    ) {}

    /**
     * @return list<TrustedPeripheralRecord>
     */
    public function cameras(Request $request): array
    {
        $station = $this->station->forRequest($request);

        return $station === null ? [] : $this->peripherals->approvedOnStation($station->id, PeripheralKind::Camera);
    }
}
