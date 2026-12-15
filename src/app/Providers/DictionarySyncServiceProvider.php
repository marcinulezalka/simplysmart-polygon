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
use Illuminate\Contracts\Config\Repository as Config;
use Illuminate\Support\ServiceProvider;
use Simplysmart\Polygon\Console\Commands\SyncExchangeRates;
use Simplysmart\Polygon\Console\Commands\SyncHolidays;
use Simplysmart\Polygon\Console\Commands\SyncIcd;
use Simplysmart\Polygon\Console\Commands\SyncMedicinalProducts;
use Simplysmart\Polygon\Contracts\ExchangeRateProvider;
use Simplysmart\Polygon\Contracts\HolidayProvider;
use Simplysmart\Polygon\Contracts\MedicinalProductSource;
use Simplysmart\Polygon\DictionaryUpdates\DictionaryUpdaters;
use Simplysmart\Polygon\ExchangeRates\NbpTableA;
use Simplysmart\Polygon\Holidays\NagerDate;
use Simplysmart\Polygon\Icd\IcdUpdater;
use Simplysmart\Polygon\MedicinalProducts\MedicinalProductsUpdater;
use Simplysmart\Polygon\MedicinalProducts\RplXmlReport;
use Simplysmart\Polygon\Support\PolygonConfig;

/**
 * Synchronizacja słowników z zewnętrznych źródeł (docs/baza-danych.md): kursy walut z tabeli A NBP, święta z Nager.Date,
 * Rejestr Produktów Leczniczych (raport XML, słownik `medicinal-products`) i ICD-10 z Centrum e-Zdrowia (zasób FHIR,
 * słownik `icd-10`) wspólnego silnika DictionarySync. Dostawców projekt podmienia własnym wiązaniem kontraktu
 * (`bindIf`). Harmonogram: kursy w dni robocze o godzinie `polygon.exchange_rates.schedule_at` (pusta — bez
 * harmonogramu), święta raz w miesiącu (`polygon.holidays.schedule`), RPL w każdą niedzielę o
 * `polygon.medicinal_products.schedule_at` (`polygon.medicinal_products.schedule`), ICD-10 w każdą niedzielę o
 * `polygon.icd10.schedule_at` (`polygon.icd10.schedule`).
 */
final class DictionarySyncServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bindIf(ExchangeRateProvider::class, NbpTableA::class);
        $this->app->bindIf(HolidayProvider::class, NagerDate::class);
        $this->app->bindIf(MedicinalProductSource::class, RplXmlReport::class);
        $this->callAfterResolving(DictionaryUpdaters::class, static function (DictionaryUpdaters $updaters): void {
            $updaters->add(MedicinalProductsUpdater::class);
            $updaters->add(IcdUpdater::class);
        });
    }

    public function boot(): void
    {
        if (! $this->app->runningInConsole()) {
            return;
        }

        $this->commands([SyncExchangeRates::class, SyncHolidays::class, SyncMedicinalProducts::class, SyncIcd::class]);
        $this->callAfterResolving(Schedule::class, function (Schedule $schedule): void {
            $config = $this->app->make(Config::class);
            $at = $config->get(PolygonConfig::EXCHANGE_RATES_SCHEDULE_AT);

            if (is_string($at) && $at !== '') {
                $schedule->command(SyncExchangeRates::class)->weekdays()->at($at)->withoutOverlapping();
            }

            if ((bool) $config->get(PolygonConfig::HOLIDAYS_SCHEDULE)) {
                $schedule->command(SyncHolidays::class)->monthly()->withoutOverlapping();
            }

            $medicinesAt = $config->get(PolygonConfig::MEDICINAL_PRODUCTS_SCHEDULE_AT);

            if ((bool) $config->get(PolygonConfig::MEDICINAL_PRODUCTS_SCHEDULE) && is_string($medicinesAt) && $medicinesAt !== '') {
                $schedule->command(SyncMedicinalProducts::class)->weeklyOn(0, $medicinesAt)->withoutOverlapping();
            }

            $icdAt = $config->get(PolygonConfig::ICD10_SCHEDULE_AT);

            if ((bool) $config->get(PolygonConfig::ICD10_SCHEDULE) && is_string($icdAt) && $icdAt !== '') {
                $schedule->command(SyncIcd::class)->weeklyOn(0, $icdAt)->withoutOverlapping();
            }
        });
    }
}
