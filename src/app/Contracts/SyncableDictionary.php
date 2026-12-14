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

namespace Simplysmart\Polygon\Contracts;

use RuntimeException;
use Simplysmart\Polygon\DictionarySync\DictionarySyncResult;
use Simplysmart\Polygon\DictionarySync\TemporaryFiles;

/**
 * Słownik synchronizowany wspólnym silnikiem (DictionarySync\DictionarySyncRunner): każdy przebieg ma wpis
 * w `dictionary_syncs` (stan, inicjator, wynik), niezależnie od tego, kto go uruchomił — panel, harmonogram,
 * strefa albo zatwierdzona prośba (DictionaryUpdates\DictionaryUpdateRequests). update() z DictionaryUpdater
 * realizuje DictionarySync\RunsThroughSyncRunner.
 */
interface SyncableDictionary extends DictionaryUpdater
{
    /**
     * Pobiera słownik ze źródła i zapisuje go (DictionarySync\DictionaryUpsert); rekordy, których przebieg nie
     * widział, wycofuje (`is_active = false`) po znaczniku `$syncToken`.
     *
     * @param TemporaryFiles $files Pliki tymczasowe przebiegu, usuwane przez runner po zakończeniu.
     *
     * @throws RuntimeException Gdy źródło jest niedostępne albo dane są niepoprawne (komunikat trafia do przebiegu).
     */
    public function sync(string $syncToken, TemporaryFiles $files): DictionarySyncResult;
}
