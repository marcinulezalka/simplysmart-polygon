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
use Simplysmart\Polygon\DictionarySync\DictionarySyncBusy;
use Simplysmart\Polygon\DictionarySync\DictionarySyncRunner;
use Simplysmart\Polygon\DictionarySync\DictionarySyncs;
use Simplysmart\Polygon\DictionarySync\DictionarySyncSummary;
use Simplysmart\Polygon\Enums\DictionarySyncStatus;
use Simplysmart\Polygon\Enums\DictionarySyncTrigger;
use Simplysmart\Polygon\MedicinalProducts\MedicinalProductsUpdater;

/**
 * Synchronizacja Rejestru Produktów Leczniczych: domyślnie przebieg do kolejki (harmonogram co tydzień w nocy),
 * z --now w bieżącym procesie z podsumowaniem. Przebieg „harmonogram” widać w panelu słowników i w strefach.
 */
final class SyncMedicinalProducts extends Command
{
    protected $signature = 'polygon:medicinal-products:sync {--now : Wykonaj od razu, bez kolejki}';

    protected $description = 'Synchronizuje Rejestr Produktów Leczniczych (rejestry.ezdrowie.gov.pl)';

    public function handle(DictionarySyncs $syncs, DictionarySyncRunner $runner): int
    {
        try {
            if (! $this->option('now')) {
                $syncs->start(MedicinalProductsUpdater::KEY, DictionarySyncTrigger::Schedule);
                $this->info('Synchronizacja RPL dodana do kolejki.');

                return self::SUCCESS;
            }

            $sync = $runner->runNow(MedicinalProductsUpdater::KEY, DictionarySyncTrigger::Schedule);
        } catch (DictionarySyncBusy) {
            $this->warn('Synchronizacja RPL już trwa.');

            return self::SUCCESS;
        }

        if ($sync->status === DictionarySyncStatus::Failed) {
            $this->error(DictionarySyncSummary::ofSync($sync));

            return self::FAILURE;
        }

        $this->info(DictionarySyncSummary::ofSync($sync));

        return self::SUCCESS;
    }
}
