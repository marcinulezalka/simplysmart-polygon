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

/**
 * Układ skanera dokumentów (resources/scss/scanner.scss — okno, podgląd kamery, miniatury stron; bez palety) budowany Vite
 * paczki jak Pinpad\PinpadAssets; strefa wstawia go w `<head>` (`@packageAssets('polygon', ScannerAssets::ENTRIES)`)
 * i maluje klasy `.pg-scanner*` swoimi tokenami. Znaczniki daje komponent `<x-polygon::scanner>`, zachowanie —
 * resources/js/scanner.js (`initScanner()` z wejścia JS strefy).
 */
final class ScannerAssets
{
    /** @var list<string> Wejścia Vite paczki w kolejności ładowania. */
    public const array ENTRIES = [
        'resources/scss/scanner.scss',
    ];
}
