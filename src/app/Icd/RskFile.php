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

use Illuminate\Support\Carbon;

/**
 * Plik eksportu wyszukiwarki RSK3 (Icd\RskFileSource): UUID, nazwa i rozszerzenie z `basic-info`, oraz data
 * aktualizacji sparsowana z końcówki nazwy (`..._v{RRRR}_{MM}_{DD}`) — do wyboru najnowszego kandydata.
 */
final readonly class RskFile
{
    public function __construct(
        public string $uuid,
        public string $fileName,
        public string $extension,
        public ?Carbon $date,
    ) {}
}
