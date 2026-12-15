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

namespace Simplysmart\Polygon\Models;

use Illuminate\Support\Carbon;
use Simplysmart\Polygon\Enums\DictionarySyncStatus;
use Simplysmart\Polygon\Enums\DictionarySyncTrigger;

/**
 * Przebieg synchronizacji słownika (`dictionary_syncs`, docs/baza-danych.md §26): słownik (`dictionary` — klucz
 * Contracts\SyncableDictionary, `name` — jego nazwa w chwili startu), kto uruchomił (`trigger`, `zone`,
 * `account_id` — bez klucza obcego, strefy mają osobne tabele kont), znacznik przebiegu (`sync_token`), stan
 * (`status`), źródło (opcjonalne — tylko słowniki z więcej niż jednym źródłem je ustawiają, np. ICD-10: `api`/`file`,
 * Icd\IcdUpdater::SOURCE_API/SOURCE_FILE), wynik (`result` — DictionarySync\DictionarySyncResult::toArray()) albo
 * błąd i czas trwania. Tabela globalna dla instalacji, bez organizacji. Zapis tylko przez
 * DictionarySync\DictionarySyncs i DictionarySync\DictionarySyncRunner, odczyt przez
 * Queries\DictionarySyncs\LatestDictionarySync.
 *
 * @property string $dictionary
 * @property DictionarySyncStatus $status
 * @property DictionarySyncTrigger $trigger
 * @property string|null $zone
 * @property int|null $account_id
 * @property string $sync_token
 * @property string|null $source
 * @property array<array-key, mixed>|null $result
 * @property string|null $error
 * @property Carbon|null $started_at
 * @property Carbon|null $finished_at
 * @property int|null $duration_ms
 */
final class DictionarySync extends DataModel
{
    public const string TABLE = 'dictionary_syncs';

    public const string DICTIONARY = 'dictionary';

    public const string TRIGGER = 'trigger';

    public const string ZONE = 'zone';

    public const string ACCOUNT_ID = 'account_id';

    public const string SYNC_TOKEN = 'sync_token';

    public const string SOURCE = 'source';

    public const string RESULT = 'result';

    public const string ERROR = 'error';

    public const string STARTED_AT = 'started_at';

    public const string FINISHED_AT = 'finished_at';

    public const string DURATION_MS = 'duration_ms';

    /** Najdłuższy zapisywany komunikat błędu. */
    public const int ERROR_MAX = 2000;

    protected $table = self::TABLE;

    /**
     * @var array<string, mixed>
     */
    protected $attributes = ['status' => 'running', 'is_active' => true];

    public function usesRecordStatus(): bool
    {
        return false;
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            self::DICTIONARY => 'string',
            'status' => DictionarySyncStatus::class,
            self::TRIGGER => DictionarySyncTrigger::class,
            self::ZONE => 'string',
            self::ACCOUNT_ID => 'integer',
            self::SYNC_TOKEN => 'string',
            self::SOURCE => 'string',
            self::RESULT => 'array',
            self::ERROR => 'string',
            self::STARTED_AT => 'datetime',
            self::FINISHED_AT => 'datetime',
            self::DURATION_MS => 'integer',
        ];
    }
}
