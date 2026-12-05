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
use Illuminate\Validation\Rule;
use Simplysmart\Polygon\Enums\TaxRateType;
use Simplysmart\Polygon\Http\StatusMessage;
use Simplysmart\Polygon\Localization\DictionaryChangeRejected;
use Simplysmart\Polygon\Localization\DictionaryManagement;
use Simplysmart\Polygon\Localization\PackageText;
use Simplysmart\Polygon\Panel\DictionaryTab;
use Simplysmart\Polygon\Queries\Dictionaries\DictionaryList;

/**
 * Zakładka „Stawki VAT” słowników panelu: stawki kraju (`country`; `dictionaries.view`); nowa stawka i zakończenie
 * stawki (`dictionaries.manage`, Localization\DictionaryManagement; odmowa — błąd nad treścią).
 */
final readonly class TaxRateController
{
    public function __construct(
        private DictionaryScreen $screen,
        private DictionaryManagement $management,
    ) {}

    public function index(Request $request, DictionaryList $list): View
    {
        $countries = $this->screen->countries($request);

        return $this->screen->show($request, DictionaryTab::TaxRates, [...$countries, 'taxRates' => $countries['country'] === null ? collect() : $list->taxRates($countries['country']), 'taxTypes' => TaxRateType::cases()]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'country' => ['required', 'string', 'size:2'],
            'type' => ['required', Rule::enum(TaxRateType::class)],
            'rate' => ['nullable', 'required_unless:type,' . TaxRateType::Exempt->value, 'numeric', 'min:0', 'max:100'],
            'valid_from' => ['required', 'date_format:Y-m-d'],
            'note' => ['nullable', 'string', 'max:255'],
        ]);
        $country = $this->screen->country($request->string('country')->toString());
        $type = TaxRateType::from($request->string('type')->toString());
        $back = $this->screen->back(DictionaryTab::TaxRates, ['country' => $country->alpha_code_2]);

        try {
            $this->management->addTaxRate($country, $type, $type->hasPercentage() ? $request->string('rate')->toString() : null, CarbonImmutable::parse($request->string('valid_from')->toString()), is_string($validated['note'] ?? null) ? $validated['note'] : null);
        } catch (DictionaryChangeRejected) {
            return $back->withErrors(['tax' => PackageText::get('panel.dictionaries.tax_rejected')]);
        }

        return $back->with(StatusMessage::KEY, PackageText::get('panel.dictionaries.tax_added'));
    }

    public function end(Request $request, string $country, string $rate, DictionaryList $list): RedirectResponse
    {
        $request->validate(['valid_to' => ['required', 'date_format:Y-m-d']]);
        $owner = $this->screen->country($country);
        $entry = $list->taxRate($owner, $rate) ?? abort(404);
        $back = $this->screen->back(DictionaryTab::TaxRates, ['country' => $owner->alpha_code_2]);

        try {
            $this->management->endTaxRate($entry, CarbonImmutable::parse($request->string('valid_to')->toString()));
        } catch (DictionaryChangeRejected) {
            return $back->withErrors(['tax' => PackageText::get('panel.dictionaries.tax_rejected')]);
        }

        return $back->with(StatusMessage::KEY, PackageText::get('panel.dictionaries.tax_ended'));
    }
}
