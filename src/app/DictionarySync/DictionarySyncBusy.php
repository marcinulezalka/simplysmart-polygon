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

namespace Simplysmart\Polygon\DictionarySync;

use RuntimeException;

/**
 * Słownik ma już przebieg synchronizacji w stanie „trwa” (DictionarySyncs::begin()); drugi nie rusza.
 */
final class DictionarySyncBusy extends RuntimeException
{
    public static function for(string $dictionary): self
    {
        return new self("Dictionary sync already running: {$dictionary}.");
    }
}
