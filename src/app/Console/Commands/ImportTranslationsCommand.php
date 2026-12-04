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

namespace Simplysmart\Polygon\Console\Commands;

use Illuminate\Console\Command;
use Simplysmart\Polygon\Translation\TranslationDocuments;
use Simplysmart\Polygon\Translation\TranslationFileRejected;
use Simplysmart\Polygon\Translation\TranslationImport;

/**
 * Import wypełnionego szablonu tłumaczeń (TranslationImport): `polygon:translations:import {file}` zapisuje
 * tłumaczenia do nadpisań projektu `lang/vendor/<przestrzeń>/<język>/<plik>.php` (tylko klucze szablonu, niepuste);
 * plik z wieloma językami (eksport z panelu, TranslationDocuments) — każdy język po kolei.
 */
final class ImportTranslationsCommand extends Command
{
    protected $signature = 'polygon:translations:import {file : Plik JSON z szablonu polygon:translations:export}';

    protected $description = 'Importuje tłumaczenia z pliku JSON do lang/vendor projektu';

    public function handle(TranslationImport $import, TranslationDocuments $documents): int
    {
        $path = $this->argument('file');
        $path = is_string($path) ? $path : '';
        $json = is_file($path) ? file_get_contents($path) : false;

        if ($json === false || filesize($path) > TranslationImport::MAX_KILOBYTES * 1024) {
            $this->error("Nie można odczytać pliku {$path} (najwyżej " . TranslationImport::MAX_KILOBYTES . ' KB).');

            return self::FAILURE;
        }

        try {
            $parsed = $documents->parse($json);
        } catch (TranslationFileRejected) {
            $this->error('Plik musi być poprawnym JSON-em z polami "language", "source" i "texts" (albo listą "languages").');

            return self::FAILURE;
        }

        foreach ($parsed as $document) {
            $count = $import->import($document['language'], $document['source'], $document['texts']);
            $this->info("Zapisano tłumaczeń: {$count} (język {$document['language']}).");
        }

        return self::SUCCESS;
    }
}
