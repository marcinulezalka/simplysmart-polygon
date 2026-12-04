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

use Carbon\CarbonImmutable;
use Illuminate\Config\Repository;
use Illuminate\Console\Command;
use Illuminate\Database\ConnectionInterface;
use Simplysmart\Polygon\EventLog\EventLog;

/**
 * Usuwa z dziennika zdarzeń kont (`account_events`) wpisy starsze niż `polygon.event_log.retention_days` dni (0 — nic);
 * uruchamiana codziennie (Providers\EventLogServiceProvider).
 */
final class PruneAuditEvents extends Command
{
    public const string CONFIG = 'polygon.event_log.retention_days';

    protected $signature = 'polygon:audit:prune';

    protected $description = 'Usuwa stare wpisy dziennika zdarzeń kont';

    public function handle(Repository $config, ConnectionInterface $db): int
    {
        $days = $config->integer(self::CONFIG);

        if ($days <= 0) {
            $this->info('Dziennik zdarzeń bez limitu przechowywania — nic nie usunięto.');

            return self::SUCCESS;
        }

        $before = CarbonImmutable::now()->subDays($days);
        $deleted = $db->table(EventLog::TABLE)->where(EventLog::CREATED_AT, '<', $before)->delete();
        $this->info("Usunięto wpisów dziennika: {$deleted}");

        return self::SUCCESS;
    }
}
