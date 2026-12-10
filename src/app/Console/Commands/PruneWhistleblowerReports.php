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
use Simplysmart\Polygon\Whistleblowing\Whistleblowing;

/**
 * Usuwa zgłoszenia sygnalistów po terminie przechowywania (3 lata po roku zamknięcia) razem z wiadomościami i historią;
 * uruchamiana codziennie.
 */
final class PruneWhistleblowerReports extends Command
{
    protected $signature = 'polygon:whistleblowing:prune';

    protected $description = 'Usuwa zgłoszenia sygnalistów po terminie przechowywania';

    public function handle(Whistleblowing $whistleblowing): int
    {
        $this->info('Usunięto zgłoszeń: ' . $whistleblowing->prune());

        return self::SUCCESS;
    }
}
