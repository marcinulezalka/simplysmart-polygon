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

namespace Simplysmart\Polygon\Queries\DictionarySyncs;

use Simplysmart\Polygon\Contracts\ZoneRegistry;
use Simplysmart\Polygon\Database\ColumnNames;
use Simplysmart\Polygon\DictionarySync\DictionarySyncResult;
use Simplysmart\Polygon\DictionarySync\DictionarySyncState;
use Simplysmart\Polygon\Localization\PackageText;
use Simplysmart\Polygon\Models\DictionarySync;
use Simplysmart\Polygon\Models\ZoneAccount;

/**
 * Ostatni przebieg synchronizacji słownika — globalnie dla instalacji, bez względu na to, kto go uruchomił (strefa,
 * panel administratora, harmonogram, prośba). Inicjator: nazwa konta strefy przebiegu; bez konta etykieta sposobu
 * uruchomienia; konto albo strefa, których już nie ma — „konto usunięte”.
 */
final readonly class LatestDictionarySync
{
    public function __construct(
        private ZoneRegistry $zones,
    ) {}

    public function for(string $dictionary): ?DictionarySyncState
    {
        $query = DictionarySync::query();
        $query->where(DictionarySync::DICTIONARY, $dictionary);
        $query->orderByDesc(DictionarySync::STARTED_AT)->orderByDesc(ColumnNames::ID);
        $sync = $query->first();

        return $sync === null ? null : new DictionarySyncState(
            $sync->dictionary,
            $sync->status,
            $sync->trigger,
            $this->initiator($sync),
            DictionarySyncResult::fromArray($sync->result),
            $sync->source,
            $sync->error,
            $sync->started_at,
            $sync->finished_at,
            $sync->duration_ms,
        );
    }

    private function initiator(DictionarySync $sync): string
    {
        if ($sync->account_id === null) {
            return $sync->trigger->label();
        }

        $account = null;

        if ($sync->zone !== null && $this->zones->has($sync->zone)) {
            $model = $this->zones->get($sync->zone)->model;
            $account = $model === null ? null : $model::query()->find($sync->account_id);
        }

        return $account instanceof ZoneAccount ? $account->name : PackageText::get('dictionary_sync.account_deleted');
    }
}
