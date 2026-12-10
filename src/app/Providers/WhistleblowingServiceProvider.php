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
use Illuminate\Support\ServiceProvider;
use Simplysmart\Polygon\Console\Commands\PruneWhistleblowerReports;

/**
 * Zgłoszenia sygnalistów (docs/baza-danych.md §25): codzienne usuwanie zgłoszeń po terminie przechowywania
 * (`polygon:whistleblowing:prune`).
 */
final class WhistleblowingServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        if ($this->app->runningInConsole()) {
            $this->commands([PruneWhistleblowerReports::class]);
            $this->callAfterResolving(Schedule::class, static function (Schedule $schedule): void {
                $schedule->command(PruneWhistleblowerReports::class)->daily();
            });
        }
    }
}
