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

namespace Simplysmart\Polygon\Support;

use Closure;
use Generator;
use Throwable;
use XMLReader;

/**
 * Otwarcie, zamknięcie i wykrywanie błędów XMLReader strumieniowego odczytu (libxml_use_internal_errors,
 * LIBXML_NONET|LIBXML_COMPACT, try/finally po zamknięciu i przywróceniu stanu libxml) w jednym miejscu —
 * Icd\IcdImporter i MedicinalProducts\RplXmlReport czytają różne drzewa XML tym samym protokołem otwarcia,
 * zamknięcia i zgłaszania błędów; $read odpowiada tylko za przejście po własnym drzewie i wyznaczanie wierszy.
 */
final class StreamingXmlReader
{
    /**
     * @template TValue
     *
     * @param Closure(XMLReader): Generator<int, TValue> $read Przejście po otwartym $reader, zwraca wiersze przez
     *   yield; stan taki jak „widziano korzeń” należy do wołającego.
     * @param Closure(string): Throwable $failWith Wyjątek domeny wołającego dla komunikatu błędu otwarcia/parsowania.
     *
     * @return Generator<int, TValue>
     *
     * @throws Throwable Z $failWith, gdy pliku nie da się otworzyć albo XML jest uszkodzony.
     */
    public static function open(string $path, Closure $read, Closure $failWith): Generator
    {
        $reader = new XMLReader();
        $internalErrors = libxml_use_internal_errors(true);
        libxml_clear_errors();

        if (! $reader->open($path, null, LIBXML_NONET | LIBXML_COMPACT)) {
            libxml_use_internal_errors($internalErrors);

            throw $failWith('cannot open the file.');
        }

        try {
            yield from $read($reader);
            self::failOnErrors($failWith);
        } finally {
            $reader->close();
            libxml_clear_errors();
            libxml_use_internal_errors($internalErrors);
        }
    }

    /**
     * Najwcześniejszy błąd libxml, jeśli jest — do wywołania wprost w $read tuż po operacji, która mogła go
     * wywołać (np. expand()), zamiast czekać na koniec odczytu.
     *
     * @param Closure(string): Throwable $failWith
     *
     * @throws Throwable Z $failWith.
     */
    public static function failOnErrors(Closure $failWith): void
    {
        foreach (libxml_get_errors() as $error) {
            if ($error->level >= LIBXML_ERR_ERROR) {
                throw $failWith('malformed XML at line ' . $error->line . ': ' . trim($error->message));
            }
        }
    }
}
