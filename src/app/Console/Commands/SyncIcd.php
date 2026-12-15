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
use Simplysmart\Polygon\Icd\IcdUpdater;

/**
 * Synchronizacja słownika ICD-10: domyślnie przebieg do kolejki (harmonogram co tydzień w nocy), z --now
 * w bieżącym procesie z podsumowaniem. Przebieg „harmonogram” widać w panelu słowników i w strefach.
 */
final class SyncIcd extends Command
{
    protected $signature = 'polygon:icd:sync {--now : Wykonaj od razu, bez kolejki}';

    protected $description = 'Synchronizuje słownik ICD-10 z Centrum e-Zdrowia (isus.ezdrowie.gov.pl)';

    public function handle(DictionarySyncs $syncs, DictionarySyncRunner $runner): int
    {
        try {
            if (! $this->option('now')) {
                $syncs->start(IcdUpdater::KEY, DictionarySyncTrigger::Schedule);
                $this->info('Synchronizacja ICD-10 dodana do kolejki.');

                return self::SUCCESS;
            }

            $sync = $runner->runNow(IcdUpdater::KEY, DictionarySyncTrigger::Schedule);
        } catch (DictionarySyncBusy) {
            $this->warn('Synchronizacja ICD-10 już trwa.');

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
