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

use Illuminate\Support\Carbon;
use Simplysmart\Polygon\Enums\DictionarySyncStatus;
use Simplysmart\Polygon\Enums\DictionarySyncTrigger;

/**
 * Ostatni przebieg synchronizacji słownika dla widoku (Queries\DictionarySyncs\LatestDictionarySync): stan, źródło
 * (opcjonalne — tylko słowniki z więcej niż jednym źródłem, np. ICD-10), wynik, błąd, czasy i opis inicjatora —
 * konto (nazwa), a bez konta etykieta sposobu uruchomienia.
 */
final readonly class DictionarySyncState
{
    public function __construct(
        public string $dictionary,
        public DictionarySyncStatus $status,
        public DictionarySyncTrigger $trigger,
        public string $initiator,
        public DictionarySyncResult $result,
        public ?string $source,
        public ?string $error,
        public ?Carbon $startedAt,
        public ?Carbon $finishedAt,
        public ?int $durationMs,
    ) {}

    public function isRunning(): bool
    {
        return $this->status === DictionarySyncStatus::Running;
    }

    public function summary(): string
    {
        return DictionarySyncSummary::describe($this->status, $this->result, $this->error);
    }
}
