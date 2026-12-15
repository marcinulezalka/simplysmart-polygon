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

use Illuminate\Support\Facades\Storage;

/**
 * Archiwum plików, które zasiliły słownik ICD-10 — do późniejszej weryfikacji, co dokładnie trafiło do bazy
 * (Http\Controllers\Panel\Dictionaries\IcdController::import() — upload ręczny; Icd\RskFileSource — plik pobrany
 * automatycznie, gdy FHIR jest niedostępny). exists() szuka pliku, którego nazwa zawiera dany podciąg (np. UUID
 * pliku RSK3), żeby RskFileSource mógł pominąć plik już wcześniej pobrany.
 */
final class IcdArchive
{
    /** Dysk (config/filesystems.php), na którym zostają zaimportowane pliki. */
    public const string DISK = 'local';

    /** Katalog na dysku DISK z zaimportowanymi plikami słownika. */
    public const string DIRECTORY = 'polygon/icd10-imports';

    public static function exists(string $marker): bool
    {
        foreach (Storage::disk(self::DISK)->files(self::DIRECTORY) as $file) {
            if (str_contains($file, $marker)) {
                return true;
            }
        }

        return false;
    }

    public static function store(string $path, string $name): void
    {
        Storage::disk(self::DISK)->putFileAs(self::DIRECTORY, $path, $name);
    }
}
