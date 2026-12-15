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

/**
 * Wynik synchronizacji albo importu słownika: ile rekordów dodano, zmieniono i wycofano oraz ile wierszy źródła
 * przeszło przez zapis (`total`, także bez zmian). Każdy rekord liczy się raz; wyniki części słownika (np. produkty
 * i opakowania) łączy plus(). Tekst dla człowieka buduje DictionarySyncSummary. `$source` (np. ICD-10: `api`/`file`,
 * Icd\IcdUpdater::SOURCE_API/SOURCE_FILE) — tylko słowniki z więcej niż jednym źródłem, withSource(); celowo poza
 * toArray()/fromArray(), DictionarySync\DictionarySyncRunner zapisuje je osobno (Models\DictionarySync::SOURCE), żeby
 * `result` (porównywany w testach wprost) został 4-kluczowy dla słowników, które źródła nie ustawiają.
 */
final readonly class DictionarySyncResult
{
    public const string ADDED = 'added';

    public const string UPDATED = 'updated';

    public const string DEACTIVATED = 'deactivated';

    public const string TOTAL = 'total';

    public function __construct(
        public int $added = 0,
        public int $updated = 0,
        public int $deactivated = 0,
        public int $total = 0,
        public ?string $source = null,
    ) {}

    public static function empty(): self
    {
        return new self();
    }

    /**
     * Odczyt wyniku zapisanego w bazie (`dictionary_syncs.result`); brakujące albo błędne pola liczą się jako zero.
     *
     * @param array<array-key, mixed>|null $values
     */
    public static function fromArray(?array $values): self
    {
        $count = static fn(string $key): int => is_int($values[$key] ?? null) ? max(0, $values[$key]) : 0;

        return new self($count(self::ADDED), $count(self::UPDATED), $count(self::DEACTIVATED), $count(self::TOTAL));
    }

    public function plus(self $other): self
    {
        return new self(
            $this->added + $other->added,
            $this->updated + $other->updated,
            $this->deactivated + $other->deactivated,
            $this->total + $other->total,
            $other->source ?? $this->source,
        );
    }

    public function withDeactivated(int $deactivated): self
    {
        return new self($this->added, $this->updated, $this->deactivated + $deactivated, $this->total, $this->source);
    }

    public function withSource(string $source): self
    {
        return new self($this->added, $this->updated, $this->deactivated, $this->total, $source);
    }

    /**
     * @return array{added: int, updated: int, deactivated: int, total: int}
     */
    public function toArray(): array
    {
        return [
            self::ADDED => $this->added,
            self::UPDATED => $this->updated,
            self::DEACTIVATED => $this->deactivated,
            self::TOTAL => $this->total,
        ];
    }
}
