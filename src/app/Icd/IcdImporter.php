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
use XMLReader;
use ZipArchive;

/**
 * Zapis słownika ICD — jedno miejsce normalizacji wierszy i zapisu (DictionarySync\DictionaryUpsert) dla importu
 * pliku w panelu i synchronizacji z CeZ (Icd\IcdUpdater). Wiersz: kod (bez BOM i spacji, wielkimi literami), nazwa
 * (do 255 znaków) i opcjonalnie kod nadrzędny; wiersz bez kodu albo nazwy i wiersz nagłówka („code”/„kod”) są
 * pomijane. Import pliku tylko dodaje i zmienia kody — wycofuje dopiero pełna synchronizacja z jej znacznikiem
 * przebiegu. Rozpoznanie formatu po zawartości (przesłany plik trafia pod tymczasową ścieżkę bez rozszerzenia):
 * - ZIP (eksport wyszukiwarki RSK3 Centrum e-Zdrowia): dokładnie jeden plik XML w środku, wypakowany strumieniowo
 *   do pliku tymczasowego i czytany jak niżej;
 * - XML tego samego eksportu: drzewo `<node code="..."><name>…</name><nodes>…</nodes></node>`, czytane strumieniowo
 *   (XMLReader, jak Icd\IcdUpdater i RplXmlReport) — pamięć nie rośnie z wielkością eksportu. Węzeł bez kodu albo
 *   bez nazwy nie trafia do słownika, ale jego kod (jeśli jest) i tak staje się kodem nadrzędnym dzieci;
 * - CSV (własny plik administratora): UTF-8 (albo Windows-1250 — przekodowany), separator „;” albo „,”.
 */
final readonly class IcdImporter
{
    private const int NAME_MAX = 255;

    private const int CODE_MAX = 16;

    /** Wiersz nagłówka pliku CSV: pierwsza kolumna o tej treści. */
    private const array HEADERS = ['code', 'kod'];

    public function __construct(
        private DictionaryUpsert $upsert,
    ) {}

    /**
     * @throws RuntimeException Gdy pliku nie da się otworzyć albo nie jest poprawnym ZIP-em, XML-em ani CSV-em.
     */
    public function import(string $path, string $system = IcdCode::ICD10, ?string $syncToken = null): DictionarySyncResult
    {
        $handle = is_file($path) ? fopen($path, 'rb') : false;

        if ($handle === false) {
            throw new RuntimeException("cannot open the file [{$path}].");
        }

        $head = (string) fread($handle, 4);

        if (str_starts_with($head, 'PK')) {
            fclose($handle);
            $xmlPath = $this->extractedXml($path);

            try {
                return $this->store($this->xmlRows($xmlPath), $syncToken, $system);
            } finally {
                unlink($xmlPath);
            }
        }

        rewind($handle);
        $sniff = ltrim((string) fread($handle, 1024), "\xEF\xBB\xBF \t\r\n");

        if (str_starts_with($sniff, '<')) {
            fclose($handle);

            return $this->store($this->xmlRows($path), $syncToken, $system);
        }

        rewind($handle);

        try {
            return $this->store($this->csvRows($handle), $syncToken, $system);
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

    /**
     * Jedyny plik XML z ZIP-a, wypakowany strumieniowo do nowego pliku tymczasowego (wywołujący go usuwa).
     *
     * @throws RuntimeException Gdy ZIP-a nie da się otworzyć, nie zawiera dokładnie jednego pliku XML albo nie
     *                           da się go wypakować.
     */
    private function extractedXml(string $zipPath): string
    {
        $zip = new ZipArchive();

        if ($zip->open($zipPath) !== true) {
            throw new RuntimeException('cannot open the ZIP file.');
        }

        $name = null;

        for ($i = 0; $i < $zip->numFiles; $i++) {
            $entry = $zip->getNameIndex($i);

            if (is_string($entry) && str_ends_with(strtolower($entry), '.xml')) {
                if ($name !== null) {
                    $zip->close();

                    throw new RuntimeException('the ZIP file contains more than one XML file.');
                }

                $name = $entry;
            }
        }

        if ($name === null) {
            $zip->close();

            throw new RuntimeException('the ZIP file does not contain an XML file.');
        }

        $source = $zip->getStream($name);
        $target = tempnam(sys_get_temp_dir(), 'icd-import-');
        $destination = $source !== false && $target !== false ? fopen($target, 'wb') : false;

        if ($source === false || $destination === false) {
            $zip->close();

            throw new RuntimeException('cannot extract the XML file from the ZIP.');
        }

        stream_copy_to_stream($source, $destination);
        fclose($source);
        fclose($destination);
        $zip->close();

        return (string) $target;
    }

    /**
     * Wiersze drzewa XML `<node code="..."><name>…</name><nodes>…</nodes></node>` eksportu RSK3, czytane
     * strumieniowo (XMLReader) — pamięć nie rośnie z wielkością eksportu.
     *
     * @return Generator<int, array{code: string, name: string, parent: string|null}>
     *
     * @throws RuntimeException Gdy pliku nie da się otworzyć albo nie jest poprawnym XML-em.
     */
    private function xmlRows(string $path): Generator
    {
        $reader = new XMLReader();
        $internalErrors = libxml_use_internal_errors(true);
        libxml_clear_errors();

        if (! $reader->open($path, null, LIBXML_NONET | LIBXML_COMPACT)) {
            libxml_use_internal_errors($internalErrors);

            throw new RuntimeException('cannot open the XML file.');
        }

        /** @var list<array{own: string, parent: string|null, resolved: string|null, name: string}> $stack */
        $stack = [];
        $inName = false;
        $seenRoot = false;

        try {
            while ($reader->read()) {
                if ($reader->nodeType === XMLReader::ELEMENT && ! $seenRoot) {
                    $seenRoot = true;
                }

                if ($reader->nodeType === XMLReader::ELEMENT && $reader->localName === 'node') {
                    $own = trim((string) $reader->getAttribute('code'));
                    $parent = $stack === [] ? null : end($stack)['resolved'];
                    $stack[] = ['own' => $own, 'parent' => $parent, 'resolved' => $own !== '' ? $own : $parent, 'name' => ''];

                    if ($reader->isEmptyElement) {
                        array_pop($stack);
                    }
                } elseif ($reader->nodeType === XMLReader::ELEMENT && $reader->localName === 'name') {
                    $inName = ! $reader->isEmptyElement;
                } elseif ($inName && $stack !== [] && in_array($reader->nodeType, [XMLReader::TEXT, XMLReader::CDATA], true)) {
                    $top = array_pop($stack);
                    $top['name'] .= $reader->value;
                    $stack[] = $top;
                } elseif ($reader->nodeType === XMLReader::END_ELEMENT && $reader->localName === 'name') {
                    $inName = false;
                } elseif ($reader->nodeType === XMLReader::END_ELEMENT && $reader->localName === 'node') {
                    $entry = array_pop($stack);

                    if ($entry !== null) {
                        yield ['code' => $entry['own'], 'name' => $entry['name'], 'parent' => $entry['parent']];
                    }
                }
            }

            self::failOnXmlErrors();
        } finally {
            $reader->close();
            libxml_clear_errors();
            libxml_use_internal_errors($internalErrors);
        }

        if (! $seenRoot) {
            throw new RuntimeException('the file is empty or not XML.');
        }
    }

    /**
     * @throws RuntimeException
     */
    private static function failOnXmlErrors(): void
    {
        foreach (libxml_get_errors() as $error) {
            if ($error->level >= LIBXML_ERR_ERROR) {
                throw new RuntimeException('malformed XML at line ' . $error->line . ': ' . trim($error->message));
            }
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
