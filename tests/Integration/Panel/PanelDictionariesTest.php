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

namespace Simplysmart\Polygon\Tests\Integration\Panel;

use Illuminate\Support\Facades\Http;
use Simplysmart\Polygon\Database\Seeders\HeroOrganizationSeeder;
use Simplysmart\Polygon\Database\Seeders\MeasureUnitsSeeder;
use Simplysmart\Polygon\Enums\ExchangeRateSource;
use Simplysmart\Polygon\Install\Installer;
use Simplysmart\Polygon\Models\Dictionaries\Country;
use Simplysmart\Polygon\Models\Dictionaries\Currency;
use Simplysmart\Polygon\Models\Dictionaries\ExchangeRate;
use Simplysmart\Polygon\Models\Dictionaries\Holiday;
use Simplysmart\Polygon\Models\Dictionaries\TaxRate;
use Simplysmart\Polygon\Models\PolygonAccount;
use Simplysmart\Polygon\Panel\DictionaryTab;
use Simplysmart\Polygon\Tests\Integration\Zones\ZoneTestCase;

/**
 * Sekcja „Słowniki” panelu: każda zakładka, włączanie wpisów (bez wpisu domyślnego), kursy ręczne i z NBP, dni wolne
 * ręczne i z Nager.Date, stawki VAT, jednostki miar kraju; zmiany tylko z `dictionaries.manage`.
 */
class PanelDictionariesTest extends ZoneTestCase
{
    use PanelAccounts;

    private Country $poland;

    private Currency $euro;

    protected function setUp(): void
    {
        parent::setUp();

        Http::preventStrayRequests();
        config(['app.locale' => 'pl', 'polygon.locale.enabled' => ['pl']]);
        $this->seed(HeroOrganizationSeeder::class);
        $this->app->make(Installer::class)->install();
        $this->poland = (new Country())->forceFill(['name' => 'Polska', 'alpha_code_2' => 'PL', 'flag_icon' => 'pl', 'is_active' => true, 'is_default' => true]);
        $this->poland->save();
        $this->euro = (new Currency())->forceFill(['name' => 'euro', 'alpha_code_3' => 'EUR', 'is_active' => true]);
        $this->euro->save();
    }

    public function test_every_tab_opens(): void
    {
        $this->signedIn($this->support(), 'polygon');

        foreach (DictionaryTab::cases() as $tab) {
            $page = (string) $this->get(route('polygon.' . $tab->routeName()))->assertOk()->assertSee($tab->label())->getContent();
            $this->assertMatchesRegularExpression('#href="' . preg_quote(route('polygon.' . $tab->routeName()), '#') . '"\s+aria-current="page"#', $page);
            $this->assertStringEndsWith('/polygon/settings/dictionaries/' . $tab->value, route('polygon.' . $tab->routeName()));
        }

        $index = (string) $this->get(route('polygon.dictionaries.index'))->assertOk()->getContent();
        $this->assertMatchesRegularExpression('#href="' . preg_quote(route('polygon.dictionaries.countries'), '#') . '"\s+aria-current="page"#', $index);

        $this->get(route('polygon.dictionaries.countries', ['q' => 'pol']))->assertOk()->assertSee('Polska')->assertSee('Wpisów: 1')->assertSee('/polygon/flagi/pl.svg', false);
        $this->get('/polygon/settings/dictionaries/unknown')->assertNotFound();
    }

    public function test_entries_are_enabled_and_disabled_except_the_default(): void
    {
        $this->signedIn($this->support(), 'polygon');

        $this->post(route('polygon.dictionaries.currencies.toggle', ['code' => 'EUR']))->assertRedirect(route('polygon.dictionaries.currencies'));
        $this->assertFalse($this->euro->refresh()->is_active);

        $this->post(route('polygon.dictionaries.countries.toggle', ['code' => 'PL']));
        $this->assertTrue($this->poland->refresh()->is_active);
        $this->post(route('polygon.dictionaries.countries.toggle', ['code' => 'XX']))->assertNotFound();
    }

    public function test_exchange_rates_are_added_removed_and_fetched(): void
    {
        $this->signedIn($this->support(), 'polygon');
        Http::fake(['api.nbp.pl/*' => Http::response([['no' => '1/A/NBP/2026', 'effectiveDate' => now()->subDay()->toDateString(), 'rates' => [['code' => 'EUR', 'mid' => 4.2]]]])]);

        $this->post(route('polygon.dictionaries.exchange-rates.store'), ['currency' => 'EUR', 'date' => now()->subDays(40)->toDateString(), 'rate' => '4.31']);
        $manual = ExchangeRate::query()->sole();
        $this->assertSame(ExchangeRateSource::Manual, $manual->source);

        $this->post(route('polygon.dictionaries.exchange-rates.sync'))->assertRedirect();
        $this->assertSame(2, ExchangeRate::query()->count());
        $this->get(route('polygon.dictionaries.exchange-rates', ['currency' => 'EUR']))->assertOk()->assertSee('1/A/NBP/2026');

        $this->delete(route('polygon.dictionaries.exchange-rates.destroy', ['rate' => $manual->token]));
        $nbp = ExchangeRate::query()->sole();
        $this->delete(route('polygon.dictionaries.exchange-rates.destroy', ['rate' => $nbp->token]));
        $this->assertSame(ExchangeRateSource::Nbp, ExchangeRate::query()->sole()->source);
    }

    public function test_holidays_are_added_removed_and_fetched(): void
    {
        $this->signedIn($this->support(), 'polygon');
        Http::fake(['date.nager.at/*' => Http::response([['date' => '2026-11-11', 'localName' => 'Święto Niepodległości', 'name' => 'Independence Day', 'global' => true, 'types' => ['Public']]])]);

        $this->post(route('polygon.dictionaries.holidays.store'), ['country' => 'PL', 'date' => '2026-12-24', 'name' => 'Wigilia'])
            ->assertRedirect(route('polygon.dictionaries.holidays', ['country' => 'PL', 'year' => 2026]));
        $this->post(route('polygon.dictionaries.holidays.sync'), ['country' => 'PL', 'year' => 2026]);
        $this->get(route('polygon.dictionaries.holidays', ['country' => 'PL', 'year' => 2026]))->assertOk()->assertSee('Wigilia')->assertSee('Święto Niepodległości');

        $manual = Holiday::query()->where('name', 'Wigilia')->sole();
        $this->delete(route('polygon.dictionaries.holidays.destroy', ['country' => 'PL', 'holiday' => $manual->token]));
        $this->assertSame(1, Holiday::query()->count());
    }

    public function test_tax_rates_are_added_and_ended(): void
    {
        $this->signedIn($this->support(), 'polygon');

        $this->post(route('polygon.dictionaries.tax-rates.store'), ['country' => 'PL', 'type' => 'standard', 'rate' => '23', 'valid_from' => '2011-01-01'])->assertRedirect();
        $rate = TaxRate::query()->sole();
        $this->put(route('polygon.dictionaries.tax-rates.end', ['country' => 'PL', 'rate' => $rate->token]), ['valid_to' => '2030-12-31']);

        $this->assertSame('2030-12-31', $rate->refresh()->valid_to?->toDateString());
        $this->get(route('polygon.dictionaries.tax-rates'))->assertOk()->assertSee('Zakończono stawkę VAT.');
    }

    public function test_measure_units_of_the_chosen_country_are_listed(): void
    {
        foreach (['US' => 'Stany Zjednoczone', 'DE' => 'Niemcy'] as $code => $name) {
            (new Country())->forceFill(['name' => $name, 'alpha_code_2' => $code, 'is_active' => true])->save();
        }

        $this->seed(MeasureUnitsSeeder::class);
        $this->signedIn($this->support(), 'polygon');

        $this->get(route('polygon.dictionaries.measure-units'))->assertOk()
            ->assertSeeInOrder(['szt.', 'sztuka', 'Sztuki', 'H87'])->assertSee('kilogram')->assertDontSee('funt');
        $this->get(route('polygon.dictionaries.measure-units', ['country' => 'US']))->assertOk()
            ->assertSeeInOrder(['lb', 'funt', 'LBR']);
        $this->get(route('polygon.dictionaries.measure-units', ['country' => 'DE']))->assertOk()
            ->assertSee('Kraj nie ma jednostek miar.');
    }

    public function test_an_account_without_permissions_cannot_change_dictionaries(): void
    {
        $this->signedIn($this->account(PolygonAccount::class, ['email' => 'guest@example.com']), 'polygon');

        $this->get(route('polygon.dictionaries.index'))->assertForbidden();
        $this->post(route('polygon.dictionaries.currencies.toggle', ['code' => 'EUR']))->assertForbidden();
        $this->assertTrue($this->euro->refresh()->is_active);
    }
}
