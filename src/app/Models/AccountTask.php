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

use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Support\Carbon;
use Simplysmart\Polygon\Database\ColumnNames;
use Simplysmart\Polygon\Enums\TaskKind;
use Simplysmart\Polygon\Enums\TaskStatus;

/**
 * Zadanie z osobistej listy TODO konta strefy (Tasks\AccountTasks): numer zgłoszenia w koncie, nazwa, stan
 * (Enums\TaskStatus — kolumna `status` nie jest tu stanem rekordu), opcjonalny tytuł, opis i termin, chwila wykonania,
 * linki do commitów i adres bazowy repozytorium, adres strony, z której je zapisano (`json_attributes.source_url`),
 * rodzaj (Enums\TaskKind — `json_attributes.kind`, brak albo nieznana wartość = Plain), przypisane konta panelu
 * `polygon` (`assignees`, wiele na raz) i, dla zgłoszeń z formularza, jego pola w chwili zgłoszenia
 * (`json_attributes.form_values`).
 *
 * @property string $zone
 * @property int $account_id
 * @property int $issue
 * @property TaskStatus $status
 * @property ?string $title
 * @property ?string $description
 * @property ?Carbon $due_on
 * @property ?Carbon $completed_at
 * @property ?string $repository_url
 */
final class AccountTask extends DataModel
{
    public const string TABLE = 'account_tasks';

    public const string FOREIGN_KEY = 'account_task_id';

    public const string ZONE = 'zone';

    public const string ACCOUNT_ID = 'account_id';

    public const string ISSUE = 'issue';

    public const string TITLE = 'title';

    public const string DESCRIPTION = 'description';

    public const string DUE_ON = 'due_on';

    public const string COMPLETED_AT = 'completed_at';

    public const string REPOSITORY_URL = 'repository_url';

    /** Linki do commitów realizujących zadanie (lista adresów, jeden na repozytorium). */
    public const string COMMITS = 'json_commits';

    /** Klucz `json_attributes` z adresem strony, z której zadanie zapisano. */
    public const string SOURCE_URL = 'source_url';

    /** Klucz `json_attributes` z rodzajem zadania (Enums\TaskKind). */
    public const string KIND = 'kind';

    /** Klucz `json_attributes` z polami formularza w chwili zgłoszenia (nazwa => wartość). */
    public const string FORM_VALUES = 'form_values';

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
     * Rodzaj zadania; Plain, gdy nie zapisano albo wartość jest nieznana.
     */
    public function kind(): TaskKind
    {
        $attributes = $this->getAttribute(ColumnNames::JSON_ATTRIBUTES);
        $kind = is_array($attributes) ? ($attributes[self::KIND] ?? null) : null;

        return is_string($kind) ? (TaskKind::tryFrom($kind) ?? TaskKind::Plain) : TaskKind::Plain;
    }

    /**
     * Pola formularza zapisane przy zgłoszeniu (nazwa => wartość); pusta tablica, gdy ich nie ma.
     *
     * @return array<string, string>
     */
    public function formValues(): array
    {
        $attributes = $this->getAttribute(ColumnNames::JSON_ATTRIBUTES);
        $values = is_array($attributes) ? ($attributes[self::FORM_VALUES] ?? null) : null;

        if (! is_array($values)) {
            return [];
        }

        $formValues = [];

        foreach ($values as $field => $value) {
            if (is_string($field) && is_string($value)) {
                $formValues[$field] = $value;
            }
        }

        return $formValues;
    }

    /**
     * Konta panelu `polygon` przypisane do zadania.
     *
     * @return BelongsToMany<PolygonAccount, $this>
     */
    public function assignees(): BelongsToMany
    {
        return $this->belongsToMany(PolygonAccount::class, 'account_task_assignees', self::FOREIGN_KEY, 'polygon_account_id')->withTimestamps();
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
            self::REPOSITORY_URL => 'string',
            self::COMMITS => 'array',
        ];
    }
}
