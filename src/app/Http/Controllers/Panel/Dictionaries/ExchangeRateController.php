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

namespace Simplysmart\Polygon\Http\Controllers\Panel\Dictionaries;

use Carbon\CarbonImmutable;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Simplysmart\Polygon\Database\ColumnNames;
use Simplysmart\Polygon\ExchangeRates\ExchangeRatesRejected;
use Simplysmart\Polygon\ExchangeRates\ExchangeRatesUnavailable;
use Simplysmart\Polygon\ExchangeRates\ExchangeRateSync;
use Simplysmart\Polygon\ExchangeRates\ManualExchangeRates;
use Simplysmart\Polygon\Http\StatusMessage;
use Simplysmart\Polygon\Localization\PackageText;
use Simplysmart\Polygon\Models\Dictionaries\Currency;
use Simplysmart\Polygon\Panel\DictionaryTab;
use Simplysmart\Polygon\Queries\Dictionaries\ExchangeRatesOn;

/**
 * Zakładka „Kursy walut” słowników panelu: kursy z filtrem waluty (`currency`), stronicowane (`dictionaries.view`);
 * kurs ręczny, jego usunięcie i pobranie kursów z NBP za ostatnie SYNC_DAYS_BACK dni (`dictionaries.manage`).
 */
final readonly class ExchangeRateController
{
    private const int PER_PAGE = 50;

    private const int SYNC_DAYS_BACK = 31;

    public function __construct(
        private DictionaryScreen $screen,
    ) {}

    public function index(Request $request, ExchangeRatesOn $rates): View
    {
        $query = Currency::query();
        $query->where(ColumnNames::IS_ACTIVE, true);
        $query->where('alpha_code_3', '!=', ExchangeRatesOn::BASE_CURRENCY);
        $query->orderBy('alpha_code_3');
        $currencies = $query->get();
        $code = strtoupper($request->string('currency')->toString());
        $currency = $currencies->first(static fn(Currency $entry): bool => $entry->alpha_code_3 === $code);

        return $this->screen->show($request, DictionaryTab::ExchangeRates, ['currencies' => $currencies, 'currency' => $currency, 'rates' => $rates->page($currency, null, null, self::PER_PAGE)]);
    }

    public function store(Request $request, ManualExchangeRates $rates): RedirectResponse
    {
        $request->validate([
            'currency' => ['required', 'string', 'size:3'],
            'date' => ['required', 'date_format:Y-m-d', 'before_or_equal:today'],
            'rate' => ['required', 'numeric', 'gt:0', 'max:1000000'],
        ]);
        $currency = Currency::query()->where('alpha_code_3', strtoupper($request->string('currency')->toString()))->first() ?? abort(404);
        $back = $this->screen->back(DictionaryTab::ExchangeRates);

        try {
            $rates->addManual($currency, CarbonImmutable::parse($request->string('date')->toString()), $request->string('rate')->toString());
        } catch (ExchangeRatesRejected) {
            return $back->withErrors(['rate' => PackageText::get('panel.dictionaries.rate_rejected')]);
        }

        return $back->with(StatusMessage::KEY, PackageText::get('panel.dictionaries.rate_added'));
    }

    public function destroy(string $rate, ExchangeRatesOn $query, ManualExchangeRates $rates): RedirectResponse
    {
        $entry = $query->find($rate) ?? abort(404);
        $back = $this->screen->back(DictionaryTab::ExchangeRates);

        try {
            $rates->removeManual($entry);
        } catch (ExchangeRatesRejected) {
            return $back->withErrors(['rate' => PackageText::get('panel.dictionaries.rate_remove_rejected')]);
        }

        return $back->with(StatusMessage::KEY, PackageText::get('panel.dictionaries.rate_removed'));
    }

    public function sync(ExchangeRateSync $sync): RedirectResponse
    {
        $today = CarbonImmutable::today();
        $back = $this->screen->back(DictionaryTab::ExchangeRates);

        try {
            $saved = $sync->sync($today->subDays(self::SYNC_DAYS_BACK), $today);
        } catch (ExchangeRatesUnavailable) {
            return $back->withErrors(['rate' => PackageText::get('panel.dictionaries.source_unavailable')]);
        }

        return $back->with(StatusMessage::KEY, PackageText::get('panel.dictionaries.synced', ['count' => (string) $saved]));
    }
}
