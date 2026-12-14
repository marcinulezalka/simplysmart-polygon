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

use Illuminate\Config\Repository;
use Illuminate\Contracts\Bus\Dispatcher;
use Illuminate\Database\DatabaseManager;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;
use Simplysmart\Polygon\Database\ColumnNames;
use Simplysmart\Polygon\DictionaryUpdates\DictionaryUpdateRejected;
use Simplysmart\Polygon\DictionaryUpdates\DictionaryUpdaters;
use Simplysmart\Polygon\Enums\DictionarySyncStatus;
use Simplysmart\Polygon\Enums\DictionarySyncTrigger;
use Simplysmart\Polygon\Localization\PackageText;
use Simplysmart\Polygon\Models\DictionarySync;
use Simplysmart\Polygon\Support\PolygonConfig;

/**
 * Start przebiegu synchronizacji słownika — jedno wejście dla panelu, strefy, komendy, harmonogramu i prośby:
 * begin() zakłada wpis „trwa” (najwyżej jeden na słownik), start() dodatkowo wysyła RunDictionarySync do kolejki.
 * Przebieg „trwa” starszy niż `dictionary_sync.unique_for` uznaje się za przerwany (np. zatrzymany worker).
 */
final readonly class DictionarySyncs
{
    public function __construct(
        private DictionaryUpdaters $updaters,
        private DatabaseManager $database,
        private Dispatcher $bus,
        private Repository $config,
    ) {}

    /**
     * @throws DictionaryUpdateRejected Gdy słownik nie jest zarejestrowany.
     * @throws DictionarySyncBusy Gdy słownik ma już przebieg w stanie „trwa”.
     */
    public function begin(string $dictionary, DictionarySyncTrigger $trigger, ?string $zone = null, int|string|null $accountId = null): DictionarySync
    {
        $updater = $this->updaters->find($dictionary) ?? throw DictionaryUpdateRejected::because("unknown dictionary [{$dictionary}].");

        return $this->database->connection()->transaction(function () use ($dictionary, $trigger, $zone, $accountId, $updater): DictionarySync {
            $this->interruptStale($dictionary);

            $query = DictionarySync::query();
            $query->where(DictionarySync::DICTIONARY, $dictionary);
            $query->where('status', DictionarySyncStatus::Running->value);

            if ($query->lockForUpdate()->exists()) {
                throw DictionarySyncBusy::for($dictionary);
            }

            $sync = new DictionarySync();
            $sync->forceFill([
                ColumnNames::NAME => mb_substr($updater->label(), 0, 255),
                DictionarySync::DICTIONARY => $dictionary,
                'status' => DictionarySyncStatus::Running,
                DictionarySync::TRIGGER => $trigger,
                DictionarySync::ZONE => $zone,
                DictionarySync::ACCOUNT_ID => $accountId === null ? null : (int) $accountId,
                DictionarySync::SYNC_TOKEN => Str::random(64),
                DictionarySync::STARTED_AT => Carbon::now(),
            ])->save();

            return $sync;
        });
    }

    /**
     * begin() i wysłanie przebiegu do kolejki.
     *
     * @throws DictionaryUpdateRejected Gdy słownik nie jest zarejestrowany.
     * @throws DictionarySyncBusy Gdy słownik ma już przebieg w stanie „trwa”.
     */
    public function start(string $dictionary, DictionarySyncTrigger $trigger, ?string $zone = null, int|string|null $accountId = null): DictionarySync
    {
        $sync = $this->begin($dictionary, $trigger, $zone, $accountId);
        $this->bus->dispatch(new RunDictionarySync($sync->sync_token, $dictionary));

        return $sync;
    }

    private function interruptStale(string $dictionary): void
    {
        $query = DictionarySync::query();
        $query->where(DictionarySync::DICTIONARY, $dictionary);
        $query->where('status', DictionarySyncStatus::Running->value);
        $query->where(DictionarySync::STARTED_AT, '<', Carbon::now()->subSeconds($this->config->integer(PolygonConfig::DICTIONARY_SYNC_UNIQUE_FOR)));

        foreach ($query->get() as $stale) {
            $stale->forceFill([
                'status' => DictionarySyncStatus::Failed,
                DictionarySync::ERROR => PackageText::get('dictionary_sync.interrupted'),
                DictionarySync::FINISHED_AT => Carbon::now(),
            ])->save();
        }
    }
}
