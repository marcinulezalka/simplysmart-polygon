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

namespace Simplysmart\Polygon\Icd;

use Generator;
use RuntimeException;
use Simplysmart\Polygon\Database\ColumnNames;
use Simplysmart\Polygon\DictionarySync\DictionarySyncResult;
use Simplysmart\Polygon\DictionarySync\DictionaryUpsert;
use Simplysmart\Polygon\Models\IcdCode;

/**
 * Zapis słownika ICD — jedno miejsce normalizacji wierszy i zapisu (DictionarySync\DictionaryUpsert) dla importu
 * pliku CSV w panelu i synchronizacji z CeZ (Icd\IcdUpdater). Wiersz: kod (bez BOM i spacji, wielkimi literami),
 * nazwa (do 255 znaków) i opcjonalnie kod nadrzędny; wiersz bez kodu albo nazwy i wiersz nagłówka („code”/„kod”) są
 * pomijane. Plik CSV: UTF-8 (albo Windows-1250 — przekodowany), separator „;” albo „,”. Import pliku tylko dodaje
 * i zmienia kody — wycofuje dopiero pełna synchronizacja z jej znacznikiem przebiegu.
 */
final readonly class IcdImporter
{
    private const int NAME_MAX = 255;

    private const int CODE_MAX = 16;

    /** Wiersz nagłówka pliku: pierwsza kolumna o tej treści. */
    private const array HEADERS = ['code', 'kod'];

    public function __construct(
        private DictionaryUpsert $upsert,
    ) {}

    /**
     * @throws RuntimeException Gdy pliku nie da się otworzyć.
     */
    public function import(string $path, string $system = IcdCode::ICD10): DictionarySyncResult
    {
        $handle = is_file($path) ? fopen($path, 'rb') : false;

        if ($handle === false) {
            throw new RuntimeException("cannot open the file [{$path}].");
        }

        try {
            return $this->store($this->csvRows($handle), null, $system);
        } finally {
            fclose($handle);
        }
    }

    /**
     * Zapis wierszy `[kod, nazwa, kod nadrzędny?]` (listy albo tablice z kluczami `code`, `name`, `parent`).
     *
     * @param iterable<array<array-key, mixed>> $rows
     * @param string|null $syncToken Znacznik przebiegu pełnej synchronizacji (wycofanie robi wywołujący).
     */
    public function store(iterable $rows, ?string $syncToken = null, string $system = IcdCode::ICD10): DictionarySyncResult
    {
        return $this->upsert->store(IcdCode::class, [IcdCode::SYSTEM, IcdCode::CODE], $this->normalized($rows, $system), $syncToken);
    }

    /**
     * @param iterable<array<array-key, mixed>> $rows
     *
     * @return Generator<int, array<string, string|null>>
     */
    private function normalized(iterable $rows, string $system): Generator
    {
        foreach ($rows as $row) {
            $code = self::code($row['code'] ?? $row[0] ?? null);
            $name = self::text($row['name'] ?? $row[1] ?? null);

            if ($code === '' || $name === '' || in_array(mb_strtolower($code), self::HEADERS, true)) {
                continue;
            }

            $parent = self::code($row['parent'] ?? $row[2] ?? null);

            yield [
                IcdCode::SYSTEM => $system,
                IcdCode::CODE => mb_substr($code, 0, self::CODE_MAX),
                ColumnNames::NAME => mb_substr($name, 0, self::NAME_MAX),
                IcdCode::PARENT_CODE => $parent === '' ? null : mb_substr($parent, 0, self::CODE_MAX),
            ];
        }
    }

    /**
     * @param resource $handle
     *
     * @return Generator<int, list<string|null>>
     */
    private function csvRows($handle): Generator
    {
        $first = (string) fgets($handle);
        $separator = substr_count($first, ';') >= substr_count($first, ',') ? ';' : ',';
        rewind($handle);

        while (($row = fgetcsv($handle, separator: $separator, escape: '')) !== false) {
            yield $row;
        }
    }

    private static function code(mixed $value): string
    {
        return strtoupper(self::text($value));
    }

    private static function text(mixed $value): string
    {
        $text = is_scalar($value) ? (string) $value : '';

        if ($text !== '' && ! mb_check_encoding($text, 'UTF-8')) {
            $text = mb_convert_encoding($text, 'UTF-8', 'Windows-1250');
        }

        return trim((string) preg_replace('/\s+/u', ' ', str_replace("\u{FEFF}", '', $text)));
    }
}
