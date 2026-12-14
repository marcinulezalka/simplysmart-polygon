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
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;
use Simplysmart\Polygon\Database\ColumnNames;
use Simplysmart\Polygon\Models\DataModel;
use Simplysmart\Polygon\Models\MainModel;
use Simplysmart\Polygon\Support\PolygonConfig;

/**
 * Wspólny zapis słownika ze źródła (docs/baza-danych.md §26): wiersze po kluczu unikalności, w paczkach po
 * `dictionary_sync.batch_size`. Przed zapisem paczki jedno zapytanie o istniejące klucze dzieli wiersze na:
 * dodane (klucza nie ma), zmienione (inna suma kontrolna kolumn domenowych, rekord wycofany albo usunięty) i bez zmian
 * (tylko `total`). Dodane i zmienione idą jednym upsertem z `is_active = true`, sumą kontrolną liczoną tak jak przy
 * zapisie modelu (§10) i znacznikiem przebiegu; bez zmian dostają sam znacznik. deactivateMissing() wycofuje rekordy,
 * których przebieg nie widział — nigdy ich nie kasuje.
 */
final readonly class DictionaryUpsert
{
    private const string KEY_GLUE = "\x1F";

    public function __construct(
        private Repository $config,
    ) {}

    /**
     * @return int<1, max>
     */
    public function batchSize(): int
    {
        return max(1, $this->config->integer(PolygonConfig::DICTIONARY_SYNC_BATCH_SIZE));
    }

    /**
     * Zapis dowolnej liczby wierszy w paczkach (każda paczka osobno; transakcję wokół całości daje wywołujący).
     *
     * @param class-string<DataModel> $model
     * @param non-empty-list<non-empty-string> $keys Kolumny klucza unikalności (indeks UNIQUE w tabeli).
     * @param iterable<array<string, mixed>> $rows Kolumny domenowe (z kluczem), bez kolumn technicznych.
     */
    public function store(string $model, array $keys, iterable $rows, ?string $syncToken = null): DictionarySyncResult
    {
        $result = DictionarySyncResult::empty();
        $batch = [];

        foreach ($rows as $row) {
            $batch[] = $row;

            if (count($batch) >= $this->batchSize()) {
                $result = $result->plus($this->storeBatch($model, $keys, $batch, $syncToken));
                $batch = [];
            }
        }

        return $batch === [] ? $result : $result->plus($this->storeBatch($model, $keys, $batch, $syncToken));
    }

    /**
     * Zapis jednej paczki; wiersze z tym samym kluczem — wygrywa ostatni.
     *
     * @param class-string<DataModel> $model
     * @param non-empty-list<non-empty-string> $keys
     * @param list<array<string, mixed>> $rows
     */
    public function storeBatch(string $model, array $keys, array $rows, ?string $syncToken = null): DictionarySyncResult
    {
        $prepared = $this->prepare($model, $keys, $rows);

        if ($prepared === []) {
            return DictionarySyncResult::empty();
        }

        $existing = $this->existing($model, $keys, $prepared);
        $now = Carbon::now();
        $write = [];
        $unchanged = [];
        $added = 0;
        $updated = 0;

        foreach ($prepared as $key => $values) {
            $current = $existing[$key] ?? null;

            if ($current === null) {
                $added++;
            } elseif ($current['checksum'] !== $values[ColumnNames::CHECKSUM] || ! $current['active'] || $current['trashed']) {
                $updated++;
            } else {
                $unchanged[] = $current['id'];

                continue;
            }

            $write[] = [
                ...$values,
                ColumnNames::TOKEN => Str::random(MainModel::TOKEN_LENGTH),
                ColumnNames::LAST_SYNC_TOKEN => $syncToken,
                ColumnNames::DELETED_AT => null,
                ColumnNames::CREATED_AT => $now,
                ColumnNames::UPDATED_AT => $now,
            ];
        }

        if ($write !== []) {
            $columns = array_keys($write[0]);
            $update = array_values(array_diff($columns, [...$keys, ColumnNames::TOKEN, ColumnNames::CREATED_AT]));
            $model::query()->toBase()->upsert($write, $keys, $update);
        }

        if ($unchanged !== [] && $syncToken !== null) {
            foreach (array_chunk($unchanged, $this->batchSize()) as $ids) {
                $model::query()->withoutGlobalScopes()->whereKey($ids)->toBase()->update([ColumnNames::LAST_SYNC_TOKEN => $syncToken]);
            }
        }

        return new DictionarySyncResult($added, $updated, 0, count($prepared));
    }

    /**
     * Wycofuje (`is_active = false`, przez model — suma kontrolna i historia jak przy każdym zapisie) aktywne rekordy
     * zapytania, których przebieg `$syncToken` nie widział. Niczego nie kasuje.
     *
     * @param Builder<covariant DataModel> $query Zawężenie do słownika (np. system kodów).
     *
     * @return int Liczba wycofanych rekordów.
     */
    public function deactivateMissing(Builder $query, string $syncToken): int
    {
        $query->where(ColumnNames::IS_ACTIVE, true);
        $query->where(static function (Builder $missing) use ($syncToken): void {
            $missing->whereNull(ColumnNames::LAST_SYNC_TOKEN)->orWhere(ColumnNames::LAST_SYNC_TOKEN, '!=', $syncToken);
        });

        $count = 0;
        $query->chunkById($this->batchSize(), static function (Collection $records) use (&$count): void {
            foreach ($records as $record) {
                $record->forceFill([ColumnNames::IS_ACTIVE => false])->save();
                $count++;
            }
        });

        return $count;
    }

    /**
     * Wiersze w postaci zapisu modelu (casty, wartości domyślne, suma kontrolna) po kluczu unikalności.
     *
     * @param class-string<DataModel> $model
     * @param non-empty-list<non-empty-string> $keys
     * @param list<array<string, mixed>> $rows
     *
     * @return array<string, array<string, mixed>>
     */
    private function prepare(string $model, array $keys, array $rows): array
    {
        $prepared = [];
        $columns = null;

        foreach ($rows as $row) {
            $record = new $model();
            $record->forceFill([...$row, ColumnNames::IS_ACTIVE => true]);
            $values = $record->getAttributes();
            $columns ??= array_keys($values);
            $values = array_merge(array_fill_keys($columns, null), $values);
            $values[ColumnNames::CHECKSUM] = $record->computeChecksum();
            $prepared[self::keyOf($keys, $values)] = $values;
        }

        return $prepared;
    }

    /**
     * @param class-string<DataModel> $model
     * @param non-empty-list<non-empty-string> $keys
     * @param array<string, array<string, mixed>> $prepared
     *
     * @return array<string, array{id: int, checksum: string|null, active: bool, trashed: bool}>
     */
    private function existing(string $model, array $keys, array $prepared): array
    {
        $query = $model::query()->withoutGlobalScopes()->toBase();

        foreach ($keys as $column) {
            $query->whereIn($column, array_values(array_unique(array_map(static fn(array $values): string => self::scalar($values[$column] ?? null), $prepared))));
        }

        $existing = [];

        foreach ($query->get([ColumnNames::ID, ColumnNames::CHECKSUM, ColumnNames::IS_ACTIVE, ColumnNames::DELETED_AT, ...$keys]) as $row) {
            $values = (array) $row;
            $key = self::keyOf($keys, $values);

            if (isset($prepared[$key])) {
                $existing[$key] = [
                    'id' => is_numeric($values[ColumnNames::ID]) ? (int) $values[ColumnNames::ID] : 0,
                    'checksum' => is_string($values[ColumnNames::CHECKSUM]) ? $values[ColumnNames::CHECKSUM] : null,
                    'active' => (bool) $values[ColumnNames::IS_ACTIVE],
                    'trashed' => $values[ColumnNames::DELETED_AT] !== null,
                ];
            }
        }

        return $existing;
    }

    /**
     * @param non-empty-list<non-empty-string> $keys
     * @param array<array-key, mixed> $values
     */
    private static function keyOf(array $keys, array $values): string
    {
        return implode(self::KEY_GLUE, array_map(static fn(string $column): string => self::scalar($values[$column] ?? null), $keys));
    }

    private static function scalar(mixed $value): string
    {
        return is_scalar($value) ? (string) $value : '';
    }
}
