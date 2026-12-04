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

namespace Simplysmart\Polygon\Providers;

use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Contracts\Events\Dispatcher;
use Illuminate\Support\ServiceProvider;
use Simplysmart\Polygon\Console\Commands\PruneAuditEvents;
use Simplysmart\Polygon\EventLog\Listeners\RecordSecurityEvent;
use Simplysmart\Polygon\EventLog\SecurityEvent;
use Simplysmart\Polygon\EventLog\Sources\HistoryEvents;
use Simplysmart\Polygon\EventLog\Sources\StoredEvents;
use Simplysmart\Polygon\Queries\EventLog\AccountEventLog;

/**
 * Dziennik zdarzeń konta (docs/baza-danych.md → „Dziennik zdarzeń konta”): źródła wpisów polygonu (zapisane zdarzenia
 * i tabele historii) pod tagiem AccountEventLog::SOURCES_TAG oraz zapis zdarzeń bezpieczeństwa (każde zdarzenie
 * z kontraktem EventLog\SecurityEvent); powiadomienia
 * zapisuje middleware grupy strefy (Http\Middleware\RecordNotificationEvent). Codziennie `polygon:audit:prune` usuwa wpisy
 * starsze niż `polygon.event_log.retention_days`.
 */
final class EventLogServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->tag([StoredEvents::class, HistoryEvents::class], AccountEventLog::SOURCES_TAG);
    }

    public function boot(Dispatcher $events): void
    {
        $events->listen(SecurityEvent::class, RecordSecurityEvent::class);

        if ($this->app->runningInConsole()) {
            $this->commands([PruneAuditEvents::class]);
            $this->callAfterResolving(Schedule::class, static function (Schedule $schedule): void {
                $schedule->command(PruneAuditEvents::class)->daily();
            });
        }
    }
}
