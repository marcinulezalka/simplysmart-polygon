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

use Simplysmart\Polygon\Database\Seeders\LegalDocumentsSeeder;

/**
 * Publikuje pierwsze wersje polityk (cookies, prywatności, RODO) z szablonów polygon. Seeder referencyjny, idempotentny:
 * wolno go uruchomić ponownie i na produkcji, dokumenty z wersją albo szkicem zostają.
 */
final class SeedLegalDocuments extends SeedCommand
{
    protected $signature = 'polygon:legal:seed';

    protected $description = 'Publikuje pierwsze wersje polityki cookies, polityki prywatności i klauzuli RODO';

    protected function seeder(): string
    {
        return LegalDocumentsSeeder::class;
    }
}
