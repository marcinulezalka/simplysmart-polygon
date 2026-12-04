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

namespace Simplysmart\Polygon\Tests\Integration\Localization;

use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Http;
use Simplysmart\Polygon\Enums\ExchangeRateSource;
use Simplysmart\Polygon\Enums\HolidaySource;
use Simplysmart\Polygon\ExchangeRates\ExchangeRatesRejected;
use Simplysmart\Polygon\ExchangeRates\ExchangeRatesUnavailable;
use Simplysmart\Polygon\ExchangeRates\ExchangeRateSync;
use Simplysmart\Polygon\ExchangeRates\ManualExchangeRates;
use Simplysmart\Polygon\Holidays\HolidaySync;
use Simplysmart\Polygon\Holidays\ManualHolidays;
use Simplysmart\Polygon\Models\Dictionaries\Country;
use Simplysmart\Polygon\Models\Dictionaries\Currency;
use Simplysmart\Polygon\Models\Dictionaries\ExchangeRate;
use Simplysmart\Polygon\Models\Dictionaries\Holiday;
use Tests\TestCase;

/**
 * Synchronizacja słowników z zewnętrznych źródeł: kursy z tabeli A NBP (ExchangeRates\ExchangeRateSync, NbpTableA)
 * i święta z Nager.Date (Holidays\HolidaySync, NagerDate) — idempotentnie, bez nadpisywania wpisów ręcznych;
 * wpisy ręczne (ManualExchangeRates, ManualHolidays) i komendy konsoli.
 */
class DictionarySyncTest extends TestCase
{
    use RefreshDatabase;

    private Currency $euro;

    private Country $poland;

    protected function setUp(): void
    {
        parent::setUp();

        Http::preventStrayRequests();
        $this->euro = (new Currency())->forceFill(['name' => 'euro', 'alpha_code_3' => 'EUR', 'is_active' => true]);
        $this->euro->save();
        (new Currency())->forceFill(['name' => 'złoty', 'alpha_code_3' => 'PLN', 'is_active' => true])->save();
        $this->poland = (new Country())->forceFill(['name' => 'Polska', 'alpha_code_2' => 'PL', 'is_active' => true]);
        $this->poland->save();
    }

    public function test_nbp_rates_are_saved_once_for_active_currencies(): void
    {
        $this->fakeNbp();
        $sync = $this->app->make(ExchangeRateSync::class);

        $this->assertSame(1, $sync->sync(CarbonImmutable::parse('2026-11-02'), CarbonImmutable::parse('2026-11-03')));
        $this->assertSame(0, $sync->sync(CarbonImmutable::parse('2026-11-02'), CarbonImmutable::parse('2026-11-03')));

        $rate = ExchangeRate::query()->sole();
        $this->assertSame('4.250000', $rate->rate);
        $this->assertSame(ExchangeRateSource::Nbp, $rate->source);
        $this->assertSame('212/A/NBP/2026', $rate->table_number);
        $this->assertSame('EUR 2026-11-02', $rate->name);
    }

    public function test_a_manual_rate_is_not_overwritten_and_only_manual_rates_are_removed(): void
    {
        $manual = $this->app->make(ManualExchangeRates::class);
        $entry = $manual->addManual($this->euro, CarbonImmutable::parse('2026-11-02'), '4.3');
        $this->fakeNbp();
        $this->app->make(ExchangeRateSync::class)->sync(CarbonImmutable::parse('2026-11-02'), CarbonImmutable::parse('2026-11-02'));

        $this->assertSame('4.300000', $entry->refresh()->rate);
        $this->assertRejected(ExchangeRatesRejected::class, fn() => $manual->addManual($this->euro, CarbonImmutable::parse('2026-11-02'), '4.4'));
        $this->assertRejected(ExchangeRatesRejected::class, fn() => $manual->addManual($this->euro, CarbonImmutable::parse('2026-11-03'), '-1'));

        $manual->removeManual($entry);
        $this->assertSame(0, ExchangeRate::query()->count());
    }

    public function test_a_period_without_tables_is_empty_and_a_server_error_is_unavailable(): void
    {
        Http::fake(['api.nbp.pl/*' => Http::sequence()->push('Brak danych', 404)->push('', 500)]);
        $sync = $this->app->make(ExchangeRateSync::class);

        $this->assertSame(0, $sync->sync(CarbonImmutable::parse('2026-11-07'), CarbonImmutable::parse('2026-11-08')));
        $this->assertRejected(ExchangeRatesUnavailable::class, fn() => $sync->sync(CarbonImmutable::parse('2026-11-07'), CarbonImmutable::parse('2026-11-08')));
    }

    public function test_public_holidays_are_saved_with_both_names_and_manual_days_stay(): void
    {
        $manual = $this->app->make(ManualHolidays::class);
        $manual->add($this->poland, CarbonImmutable::parse('2026-12-24'), 'Wigilia');
        $this->fakeNager();

        $this->assertSame(2, $this->app->make(HolidaySync::class)->sync($this->poland, 2026));

        $christmas = Holiday::query()->whereDate('holiday_date', '2026-12-25')->sole();
        $this->assertSame('Boże Narodzenie / Inne', $christmas->name);
        $this->assertSame(HolidaySource::Nager, $christmas->source);
        $this->assertSame('Wigilia', Holiday::query()->whereDate('holiday_date', '2026-12-24')->sole()->name);
        $this->assertNull(Holiday::query()->whereDate('holiday_date', '2026-05-26')->first());
        $this->assertSame(0, $this->app->make(HolidaySync::class)->sync($this->poland, 2026));
    }

    public function test_commands_sync_rates_and_holidays(): void
    {
        $this->fakeNbp();
        $this->fakeNager();

        $this->assertSame(0, Artisan::call('polygon:exchange-rates:sync', ['--from' => '2026-11-02', '--to' => '2026-11-03']));
        $this->assertSame(0, Artisan::call('polygon:holidays:sync', ['--year' => ['2026'], '--country' => ['pl']]));
        $this->assertSame(2, Artisan::call('polygon:exchange-rates:sync', ['--from' => '2026-11-03', '--to' => '2026-11-02']));

        $this->assertSame(1, ExchangeRate::query()->count());
        $this->assertSame(3, Holiday::query()->count());
    }

    private function fakeNbp(): void
    {
        Http::fake(['api.nbp.pl/*' => Http::response([[
            'no' => '212/A/NBP/2026',
            'effectiveDate' => '2026-11-02',
            'rates' => [['code' => 'EUR', 'mid' => 4.25], ['code' => 'USD', 'mid' => 3.71]],
        ]])]);
    }

    private function fakeNager(): void
    {
        Http::fake(['date.nager.at/*' => Http::response([
            ['date' => '2026-11-11', 'localName' => 'Narodowe Święto Niepodległości', 'name' => 'Independence Day', 'global' => true, 'types' => ['Public']],
            ['date' => '2026-12-25', 'localName' => 'Boże Narodzenie', 'name' => 'Christmas Day', 'global' => true, 'types' => ['Public']],
            ['date' => '2026-12-25', 'localName' => 'Inne', 'name' => 'Other', 'global' => true, 'types' => ['Public']],
            ['date' => '2026-12-24', 'localName' => 'Wigilia', 'name' => 'Christmas Eve', 'global' => true, 'types' => ['Public']],
            ['date' => '2026-05-26', 'localName' => 'Dzień Matki', 'name' => "Mother's Day", 'global' => true, 'types' => ['Observance']],
        ])]);
    }

    /**
     * @param  class-string<\Throwable>  $exception
     */
    private function assertRejected(string $exception, callable $action): void
    {
        try {
            $action();
        } catch (\Throwable $thrown) {
            $this->assertInstanceOf($exception, $thrown);

            return;
        }

        $this->fail("Oczekiwano {$exception}.");
    }
}
