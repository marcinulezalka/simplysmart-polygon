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
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Redirector;
use Illuminate\Validation\Rule;
use Simplysmart\Polygon\Database\ColumnNames;
use Simplysmart\Polygon\Enums\TaxRateType;
use Simplysmart\Polygon\ExchangeRates\ExchangeRatesRejected;
use Simplysmart\Polygon\ExchangeRates\ExchangeRatesUnavailable;
use Simplysmart\Polygon\ExchangeRates\ExchangeRateSync;
use Simplysmart\Polygon\ExchangeRates\ManualExchangeRates;
use Simplysmart\Polygon\Holidays\HolidaysRejected;
use Simplysmart\Polygon\Holidays\HolidaysUnavailable;
use Simplysmart\Polygon\Holidays\HolidaySync;
use Simplysmart\Polygon\Holidays\ManualHolidays;
use Simplysmart\Polygon\Http\StatusMessage;
use Simplysmart\Polygon\Localization\Dictionary;
use Simplysmart\Polygon\Localization\DictionaryChangeRejected;
use Simplysmart\Polygon\Localization\DictionaryManagement;
use Simplysmart\Polygon\Localization\PackageText;
use Simplysmart\Polygon\Models\Dictionaries\Country;
use Simplysmart\Polygon\Models\Dictionaries\Currency;
use Simplysmart\Polygon\Panel\DictionaryTab;
use Simplysmart\Polygon\Panel\PanelScreen;
use Simplysmart\Polygon\Queries\Dictionaries\DictionaryList;
use Simplysmart\Polygon\Queries\Dictionaries\ExchangeRatesOn;
use Simplysmart\Polygon\Queries\Dictionaries\HolidaysIn;

/**
 * Zmiany w sekcji „Słowniki” panelu (`dictionaries.manage`): włączanie i wyłączanie krajów, języków i walut (bez wpisów
 * domyślnych i języków interfejsu), kursy ręczne i pobranie kursów z NBP, dni wolne ręczne i pobranie świąt z Nager.Date,
 * nowa stawka VAT i zakończenie stawki. Po zmianie powrót do zakładki z komunikatem; odmowa — błąd nad treścią.
 */
final readonly class DictionaryActionController
{
    private const int SYNC_DAYS_BACK = 31;

    public function __construct(
        private PanelScreen $screen,
        private Redirector $redirect,
    ) {}

    public function toggle(string $dictionary, string $code, DictionaryList $list, DictionaryManagement $management): RedirectResponse
    {
        $kind = Dictionary::tryFrom($dictionary) ?? abort(404);
        $entry = $list->find($kind, $code) ?? abort(404);
        $back = $this->back(DictionaryTab::from($kind->value));

        try {
            $management->setActive($entry, $entry->is_active !== true);
        } catch (DictionaryChangeRejected) {
            return $back->withErrors(['dictionary' => PackageText::get('panel.dictionaries.toggle_rejected')]);
        }

        return $back->with(StatusMessage::KEY, PackageText::get($entry->is_active ? 'panel.dictionaries.enabled' : 'panel.dictionaries.disabled', ['name' => $entry->name]));
    }

    public function addRate(Request $request, ManualExchangeRates $rates): RedirectResponse
    {
        $validated = $request->validate([
            'currency' => ['required', 'string', 'size:3'],
            'date' => ['required', 'date_format:Y-m-d', 'before_or_equal:today'],
            'rate' => ['required', 'numeric', 'gt:0', 'max:1000000'],
        ]);
        $currency = Currency::query()->where('alpha_code_3', strtoupper($request->string('currency')->toString()))->first() ?? abort(404);
        $back = $this->back(DictionaryTab::ExchangeRates);

        try {
            $rates->addManual($currency, CarbonImmutable::parse($request->string('date')->toString()), $request->string('rate')->toString());
        } catch (ExchangeRatesRejected) {
            return $back->withErrors(['rate' => PackageText::get('panel.dictionaries.rate_rejected')]);
        }

        return $back->with(StatusMessage::KEY, PackageText::get('panel.dictionaries.rate_added'));
    }

    public function removeRate(string $rate, ExchangeRatesOn $query, ManualExchangeRates $rates): RedirectResponse
    {
        $entry = $query->find($rate) ?? abort(404);
        $back = $this->back(DictionaryTab::ExchangeRates);

        try {
            $rates->removeManual($entry);
        } catch (ExchangeRatesRejected) {
            return $back->withErrors(['rate' => PackageText::get('panel.dictionaries.rate_remove_rejected')]);
        }

        return $back->with(StatusMessage::KEY, PackageText::get('panel.dictionaries.rate_removed'));
    }

    public function syncRates(ExchangeRateSync $sync): RedirectResponse
    {
        $today = CarbonImmutable::today();
        $back = $this->back(DictionaryTab::ExchangeRates);

        try {
            $saved = $sync->sync($today->subDays(self::SYNC_DAYS_BACK), $today);
        } catch (ExchangeRatesUnavailable) {
            return $back->withErrors(['rate' => PackageText::get('panel.dictionaries.source_unavailable')]);
        }

        return $back->with(StatusMessage::KEY, PackageText::get('panel.dictionaries.synced', ['count' => (string) $saved]));
    }

    public function addHoliday(Request $request, ManualHolidays $holidays): RedirectResponse
    {
        $validated = $request->validate([
            'country' => ['required', 'string', 'size:2'],
            'date' => ['required', 'date_format:Y-m-d'],
            'name' => ['required', 'string', 'max:255'],
        ]);
        $country = $this->country($request->string('country')->toString());
        $date = CarbonImmutable::parse($request->string('date')->toString());
        $back = $this->back(DictionaryTab::Holidays, ['country' => $country->alpha_code_2, 'year' => $date->year]);

        try {
            $holidays->add($country, $date, $request->string('name')->toString());
        } catch (HolidaysRejected) {
            return $back->withErrors(['holiday' => PackageText::get('panel.dictionaries.holiday_rejected')]);
        }

        return $back->with(StatusMessage::KEY, PackageText::get('panel.dictionaries.holiday_added'));
    }

    public function removeHoliday(string $country, string $holiday, HolidaysIn $query, ManualHolidays $holidays): RedirectResponse
    {
        $owner = $this->country($country);
        $entry = $query->find($owner, $holiday) ?? abort(404);
        $back = $this->back(DictionaryTab::Holidays, ['country' => $owner->alpha_code_2, 'year' => $entry->holiday_date->year]);

        try {
            $holidays->remove($entry);
        } catch (HolidaysRejected) {
            return $back->withErrors(['holiday' => PackageText::get('panel.dictionaries.holiday_remove_rejected')]);
        }

        return $back->with(StatusMessage::KEY, PackageText::get('panel.dictionaries.holiday_removed'));
    }

    public function syncHolidays(Request $request, HolidaySync $sync): RedirectResponse
    {
        $country = $this->country($request->string('country')->toString());
        $year = $request->integer('year', CarbonImmutable::today()->year);
        $back = $this->back(DictionaryTab::Holidays, ['country' => $country->alpha_code_2, 'year' => $year]);

        if ($year < 1901 || $year > 2199) {
            abort(404);
        }

        try {
            $saved = $sync->sync($country, $year);
        } catch (HolidaysUnavailable) {
            return $back->withErrors(['holiday' => PackageText::get('panel.dictionaries.source_unavailable')]);
        }

        return $back->with(StatusMessage::KEY, PackageText::get('panel.dictionaries.synced', ['count' => (string) $saved]));
    }

    public function addTaxRate(Request $request, DictionaryManagement $management): RedirectResponse
    {
        $validated = $request->validate([
            'country' => ['required', 'string', 'size:2'],
            'type' => ['required', Rule::enum(TaxRateType::class)],
            'rate' => ['nullable', 'required_unless:type,' . TaxRateType::Exempt->value, 'numeric', 'min:0', 'max:100'],
            'valid_from' => ['required', 'date_format:Y-m-d'],
            'note' => ['nullable', 'string', 'max:255'],
        ]);
        $country = $this->country($request->string('country')->toString());
        $type = TaxRateType::from($request->string('type')->toString());
        $back = $this->back(DictionaryTab::TaxRates, ['country' => $country->alpha_code_2]);

        try {
            $management->addTaxRate($country, $type, $type->hasPercentage() ? $request->string('rate')->toString() : null, CarbonImmutable::parse($request->string('valid_from')->toString()), is_string($validated['note'] ?? null) ? $validated['note'] : null);
        } catch (DictionaryChangeRejected) {
            return $back->withErrors(['tax' => PackageText::get('panel.dictionaries.tax_rejected')]);
        }

        return $back->with(StatusMessage::KEY, PackageText::get('panel.dictionaries.tax_added'));
    }

    public function endTaxRate(Request $request, string $country, string $rate, DictionaryList $list, DictionaryManagement $management): RedirectResponse
    {
        $validated = $request->validate(['valid_to' => ['required', 'date_format:Y-m-d']]);
        $owner = $this->country($country);
        $entry = $list->taxRate($owner, $rate) ?? abort(404);
        $back = $this->back(DictionaryTab::TaxRates, ['country' => $owner->alpha_code_2]);

        try {
            $management->endTaxRate($entry, CarbonImmutable::parse($request->string('valid_to')->toString()));
        } catch (DictionaryChangeRejected) {
            return $back->withErrors(['tax' => PackageText::get('panel.dictionaries.tax_rejected')]);
        }

        return $back->with(StatusMessage::KEY, PackageText::get('panel.dictionaries.tax_ended'));
    }

    private function country(string $code): Country
    {
        return Country::query()->where('alpha_code_2', strtoupper($code))->where(ColumnNames::IS_ACTIVE, true)->first() ?? abort(404);
    }

    /**
     * @param array<string, scalar> $query
     */
    private function back(DictionaryTab $tab, array $query = []): RedirectResponse
    {
        return $this->redirect->route($this->screen->route(DictionaryController::INDEX), ['tab' => $tab->value, ...$query]);
    }
}
