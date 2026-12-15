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

use Illuminate\Contracts\Debug\ExceptionHandler;
use Illuminate\Support\Carbon;
use Simplysmart\Polygon\Contracts\SyncableDictionary;
use Simplysmart\Polygon\DictionaryUpdates\DictionaryUpdaters;
use Simplysmart\Polygon\Enums\DictionarySyncStatus;
use Simplysmart\Polygon\Enums\DictionarySyncTrigger;
use Simplysmart\Polygon\Localization\PackageText;
use Simplysmart\Polygon\Models\DictionarySync;
use Throwable;

/**
 * Wykonanie przebiegu synchronizacji — jedyne miejsce zapisu jego stanu: wywołuje sync() słownika, zapisuje wynik
 * („zakończona”) albo błąd („nieudana”) z czasem trwania i zawsze usuwa pliki tymczasowe przebiegu.
 */
final readonly class DictionarySyncRunner
{
    public function __construct(
        private DictionaryUpdaters $updaters,
        private DictionarySyncs $syncs,
        private ExceptionHandler $exceptions,
    ) {}

    /**
     * Przebieg w stanie „trwa” (DictionarySyncs::begin()); przebieg już zakończony zostaje bez zmian.
     */
    public function run(DictionarySync $sync): DictionarySync
    {
        if ($sync->status !== DictionarySyncStatus::Running) {
            return $sync;
        }

        $files = new TemporaryFiles();
        $started = hrtime(true);

        try {
            $updater = $this->updaters->find($sync->dictionary);

            if (! $updater instanceof SyncableDictionary) {
                throw new DictionarySyncFailed(PackageText::get('dictionary_sync.not_syncable', ['dictionary' => $sync->dictionary]));
            }

            $result = $updater->sync($sync->sync_token, $files);
            $sync->forceFill([
                'status' => DictionarySyncStatus::Completed,
                DictionarySync::SOURCE => $result->source,
                DictionarySync::RESULT => $result->toArray(),
                DictionarySync::ERROR => null,
            ]);
        } catch (Throwable $exception) {
            $this->exceptions->report($exception);
            $sync->forceFill([
                'status' => DictionarySyncStatus::Failed,
                DictionarySync::ERROR => mb_substr($exception->getMessage(), 0, DictionarySync::ERROR_MAX),
            ]);
        } finally {
            $files->cleanup();
        }

        $sync->forceFill([
            DictionarySync::FINISHED_AT => Carbon::now(),
            DictionarySync::DURATION_MS => intdiv(hrtime(true) - $started, 1_000_000),
        ])->save();

        return $sync;
    }

    /**
     * Przebieg od razu, w bieżącym procesie (np. w zadaniu zatwierdzonej prośby, które już działa w kolejce).
     *
     * @throws DictionarySyncBusy Gdy słownik ma już przebieg w stanie „trwa”.
     */
    public function runNow(string $dictionary, DictionarySyncTrigger $trigger, ?string $zone = null, int|string|null $accountId = null): DictionarySync
    {
        return $this->run($this->syncs->begin($dictionary, $trigger, $zone, $accountId));
    }
}
