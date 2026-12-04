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

namespace Simplysmart\Polygon\Http\Controllers\Panel;

use Carbon\CarbonImmutable;
use Illuminate\Contracts\View\Factory as ViewFactory;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Simplysmart\Polygon\Database\ColumnNames;
use Simplysmart\Polygon\Enums\TaxRateType;
use Simplysmart\Polygon\Models\Dictionaries\Country;
use Simplysmart\Polygon\Models\Dictionaries\Currency;
use Simplysmart\Polygon\Models\Dictionaries\Language;
use Simplysmart\Polygon\Panel\DictionaryTab;
use Simplysmart\Polygon\Panel\PanelScreen;
use Simplysmart\Polygon\Queries\Dictionaries\DefaultEntries;
use Simplysmart\Polygon\Queries\Dictionaries\DictionaryList;
use Simplysmart\Polygon\Queries\Dictionaries\ExchangeRatesOn;
use Simplysmart\Polygon\Queries\Dictionaries\HolidaysIn;
use Simplysmart\Polygon\Queries\Dictionaries\MeasureUnits;
use Simplysmart\Polygon\Translation\TranslationLanguages;
use Simplysmart\Polygon\Translation\TranslationTemplate;
use Simplysmart\Polygon\Zones\PolygonPermission;

/**
 * Sekcja „Słowniki” panelu (`dictionaries.view`), zakładka z adresu (Panel\DictionaryTab, nieznana — 404): kraje, języki
 * i waluty z wyszukiwaniem (`q`, nazwa albo kod) i stanem wpisów; kursy walut z filtrem waluty, stronicowane; święta kraju
 * w roku; stawki VAT kraju; tłumaczenia (włączone języki z uzupełnieniem względem języka źródłowego, TranslationController);
 * jednostki miar kraju (symbol, nazwa, rodzaj, kod UN/ECE, stan). Kraj świąt, stawek i jednostek z `country` (aktywny), domyślnie kraj aplikacji. Zmiany —
 * DictionaryActionController (`dictionaries.manage`).
 */
final readonly class DictionaryController
{
    public const string INDEX = 'dictionaries.index';

    private const int RATES_PER_PAGE = 50;

    public function __construct(
        private PanelScreen $screen,
        private DictionaryList $dictionaries,
        private DefaultEntries $defaults,
        private ViewFactory $views,
    ) {}

    public function __invoke(Request $request, ExchangeRatesOn $rates, HolidaysIn $holidays, MeasureUnits $units, TranslationLanguages $languages, TranslationTemplate $template, ?DictionaryTab $tab = null): View
    {
        $tab ??= DictionaryTab::Countries;
        $data = [...$this->screen->data($request), 'tab' => $tab, 'canManage' => $this->screen->can(PolygonPermission::DictionariesManage)];
        $dictionary = $tab->dictionary();

        if ($dictionary !== null) {
            $search = mb_strtolower(trim($request->string('q')->toString()));
            $entries = $this->dictionaries->entries($dictionary);

            if ($search !== '') {
                $code = $dictionary->model()::codeColumn();
                $entries = $entries->filter(static fn(Country|Currency|Language $entry): bool => str_contains(mb_strtolower($entry->name), $search) || (is_string($value = $entry->getAttribute($code)) && str_contains(mb_strtolower($value), $search)));
            }

            return $this->views->make('polygon::panel.dictionaries', [...$data, 'entries' => $entries->values(), 'codeColumn' => $dictionary->model()::codeColumn(), 'search' => $search]);
        }

        if ($tab === DictionaryTab::Translations) {
            $source = $languages->source();
            $targets = array_map(static fn(Language $language): array => ['language' => $language, 'counts' => $template->counts($language->code, $source)], $languages->targets());

            return $this->views->make('polygon::panel.dictionaries', [...$data, 'translationLanguages' => $targets, 'source' => $source]);
        }

        if ($tab === DictionaryTab::ExchangeRates) {
            $query = Currency::query();
            $query->where(ColumnNames::IS_ACTIVE, true);
            $query->where('alpha_code_3', '!=', ExchangeRatesOn::BASE_CURRENCY);
            $query->orderBy('alpha_code_3');
            $currencies = $query->get();
            $code = strtoupper($request->string('currency')->toString());
            $currency = $currencies->first(static fn(Currency $entry): bool => $entry->alpha_code_3 === $code);

            return $this->views->make('polygon::panel.dictionaries', [...$data, 'currencies' => $currencies, 'currency' => $currency, 'rates' => $rates->page($currency, null, null, self::RATES_PER_PAGE)]);
        }

        $query = Country::query();
        $query->where(ColumnNames::IS_ACTIVE, true);
        $query->orderBy(ColumnNames::NAME);
        $countries = $query->get();
        $code = strtoupper($request->string('country')->toString());
        $country = $countries->first(static fn(Country $entry): bool => $entry->alpha_code_2 === $code) ?? $this->defaults->country() ?? $countries->first();
        $data = [...$data, 'countries' => $countries, 'country' => $country];

        if ($tab === DictionaryTab::Holidays) {
            $year = $request->integer('year', CarbonImmutable::today()->year);
            $year = $year > 1900 && $year < 2200 ? $year : CarbonImmutable::today()->year;

            return $this->views->make('polygon::panel.dictionaries', [...$data, 'year' => $year, 'holidays' => $country === null ? collect() : $holidays->year($country, $year)]);
        }

        if ($tab === DictionaryTab::MeasureUnits) {
            return $this->views->make('polygon::panel.dictionaries', [...$data, 'units' => $country === null ? collect() : $units->forCountry($country)]);
        }

        return $this->views->make('polygon::panel.dictionaries', [...$data, 'taxRates' => $country === null ? collect() : $this->dictionaries->taxRates($country), 'taxTypes' => TaxRateType::cases()]);
    }
}
