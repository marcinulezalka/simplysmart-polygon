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
use Simplysmart\Polygon\Database\ColumnNames;
use Simplysmart\Polygon\Enums\TaskStatus;

/**
 * Zadanie z osobistej listy TODO konta strefy (Tasks\AccountTasks): numer zgłoszenia w koncie, nazwa, stan
 * (Enums\TaskStatus — kolumna `status` nie jest tu stanem rekordu), opcjonalny tytuł, opis i termin, chwila wykonania,
 * linki do commitów, które je realizują, oraz adres strony, z której je zapisano (`json_attributes.source_url`).
 *
 * @property string $zone
 * @property int $account_id
 * @property int $issue
 * @property TaskStatus $status
 * @property ?string $title
 * @property ?string $description
 * @property ?Carbon $due_on
 * @property ?Carbon $completed_at
 */
final class AccountTask extends DataModel
{
    public const string TABLE = 'account_tasks';

    public const string ZONE = 'zone';

    public const string ACCOUNT_ID = 'account_id';

    public const string ISSUE = 'issue';

    public const string TITLE = 'title';

    public const string DESCRIPTION = 'description';

    public const string DUE_ON = 'due_on';

    public const string COMPLETED_AT = 'completed_at';

    /** Linki do commitów realizujących zadanie (lista adresów, jeden na repozytorium). */
    public const string COMMITS = 'json_commits';

    /** Klucz `json_attributes` z adresem strony, z której zadanie zapisano. */
    public const string SOURCE_URL = 'source_url';

    protected $table = self::TABLE;

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [ColumnNames::STATUS => 'open'];

    public function usesRecordStatus(): bool
    {
        return false;
    }

    /**
     * Adres strony, z której zadanie zapisano, albo null, gdy nieznany.
     */
    public function sourceUrl(): ?string
    {
        $attributes = $this->getAttribute(ColumnNames::JSON_ATTRIBUTES);
        $url = is_array($attributes) ? ($attributes[self::SOURCE_URL] ?? null) : null;

        return is_string($url) ? $url : null;
    }

    /**
     * Linki do commitów realizujących zadanie; pusta lista, gdy ich nie ma.
     *
     * @return list<string>
     */
    public function commits(): array
    {
        $commits = $this->getAttribute(self::COMMITS);

        return is_array($commits) ? array_values(array_filter($commits, is_string(...))) : [];
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            self::ZONE => 'string',
            self::ACCOUNT_ID => 'integer',
            self::ISSUE => 'integer',
            ColumnNames::STATUS => TaskStatus::class,
            self::DUE_ON => 'date',
            self::COMPLETED_AT => 'datetime',
            self::COMMITS => 'array',
        ];
    }
}
