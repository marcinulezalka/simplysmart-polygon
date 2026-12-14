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

use Illuminate\Container\Container;
use Simplysmart\Polygon\Enums\DictionarySyncStatus;
use Simplysmart\Polygon\Enums\DictionarySyncTrigger;

/**
 * update() kontraktu Contracts\DictionaryUpdater dla słownika Contracts\SyncableDictionary — ścieżka zapasowa dla
 * wywołań bez kontekstu: przebieg „prośba” bez strefy i konta przez DictionarySyncRunner. Zatwierdzone prośby
 * stref idą przez DictionaryUpdates\DictionaryUpdateRequests::run(), które przekazuje strefę i konto prośby.
 *
 * @phpstan-require-implements \Simplysmart\Polygon\Contracts\SyncableDictionary
 */
trait RunsThroughSyncRunner
{
    /**
     * @throws DictionarySyncBusy Gdy słownik ma już przebieg w stanie „trwa”.
     * @throws DictionarySyncFailed Gdy przebieg się nie udał (komunikat źródła).
     */
    public function update(): string
    {
        $sync = Container::getInstance()->make(DictionarySyncRunner::class)->runNow($this->key(), DictionarySyncTrigger::Request);

        if ($sync->status === DictionarySyncStatus::Failed) {
            throw new DictionarySyncFailed((string) $sync->error);
        }

        return DictionarySyncSummary::ofSync($sync);
    }
}
