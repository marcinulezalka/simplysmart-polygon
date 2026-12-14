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

use RuntimeException;

/**
 * Pliki tymczasowe jednego przebiegu synchronizacji (np. pobrany raport XML): słownik prosi o ścieżkę przez path(),
 * a DictionarySyncRunner usuwa wszystkie w bloku `finally` (cleanup()) — także po błędzie źródła.
 */
final class TemporaryFiles
{
    /**
     * @var list<string>
     */
    private array $paths = [];

    /**
     * Nowy pusty plik w katalogu tymczasowym systemu.
     *
     * @throws RuntimeException Gdy pliku nie da się utworzyć.
     */
    public function path(string $prefix = 'dictionary-sync-'): string
    {
        $path = tempnam(sys_get_temp_dir(), $prefix);

        if ($path === false) {
            throw new RuntimeException('Cannot create a temporary file for the dictionary sync.');
        }

        $this->paths[] = $path;

        return $path;
    }

    /**
     * @return list<string>
     */
    public function all(): array
    {
        return $this->paths;
    }

    public function cleanup(): void
    {
        foreach ($this->paths as $path) {
            if (is_file($path)) {
                unlink($path);
            }
        }

        $this->paths = [];
    }
}
