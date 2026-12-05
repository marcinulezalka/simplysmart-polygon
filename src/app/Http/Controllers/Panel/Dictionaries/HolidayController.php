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
use Simplysmart\Polygon\Holidays\HolidaysRejected;
use Simplysmart\Polygon\Holidays\HolidaysUnavailable;
use Simplysmart\Polygon\Holidays\HolidaySync;
use Simplysmart\Polygon\Holidays\ManualHolidays;
use Simplysmart\Polygon\Http\StatusMessage;
use Simplysmart\Polygon\Localization\PackageText;
use Simplysmart\Polygon\Panel\DictionaryTab;
use Simplysmart\Polygon\Queries\Dictionaries\HolidaysIn;

/**
 * Zakładka „Święta” słowników panelu: dni wolne kraju (`country`) w roku (`year`, MIN_YEAR–MAX_YEAR, domyślnie bieżący;
 * `dictionaries.view`); dzień wolny ręczny, jego usunięcie i pobranie świąt roku z Nager.Date (`dictionaries.manage`).
 */
final readonly class HolidayController
{
    private const int MIN_YEAR = 1901;

    private const int MAX_YEAR = 2199;

    public function __construct(
        private DictionaryScreen $screen,
    ) {}

    public function index(Request $request, HolidaysIn $holidays): View
    {
        $countries = $this->screen->countries($request);
        $year = $request->integer('year', CarbonImmutable::today()->year);
        $year = self::validYear($year) ? $year : CarbonImmutable::today()->year;

        return $this->screen->show($request, DictionaryTab::Holidays, [...$countries, 'year' => $year, 'holidays' => $countries['country'] === null ? collect() : $holidays->year($countries['country'], $year)]);
    }

    public function store(Request $request, ManualHolidays $holidays): RedirectResponse
    {
        $request->validate([
            'country' => ['required', 'string', 'size:2'],
            'date' => ['required', 'date_format:Y-m-d'],
            'name' => ['required', 'string', 'max:255'],
        ]);
        $country = $this->screen->country($request->string('country')->toString());
        $date = CarbonImmutable::parse($request->string('date')->toString());
        $back = $this->screen->back(DictionaryTab::Holidays, ['country' => $country->alpha_code_2, 'year' => $date->year]);

        try {
            $holidays->add($country, $date, $request->string('name')->toString());
        } catch (HolidaysRejected) {
            return $back->withErrors(['holiday' => PackageText::get('panel.dictionaries.holiday_rejected')]);
        }

        return $back->with(StatusMessage::KEY, PackageText::get('panel.dictionaries.holiday_added'));
    }

    public function destroy(string $country, string $holiday, HolidaysIn $query, ManualHolidays $holidays): RedirectResponse
    {
        $owner = $this->screen->country($country);
        $entry = $query->find($owner, $holiday) ?? abort(404);
        $back = $this->screen->back(DictionaryTab::Holidays, ['country' => $owner->alpha_code_2, 'year' => $entry->holiday_date->year]);

        try {
            $holidays->remove($entry);
        } catch (HolidaysRejected) {
            return $back->withErrors(['holiday' => PackageText::get('panel.dictionaries.holiday_remove_rejected')]);
        }

        return $back->with(StatusMessage::KEY, PackageText::get('panel.dictionaries.holiday_removed'));
    }

    public function sync(Request $request, HolidaySync $sync): RedirectResponse
    {
        $country = $this->screen->country($request->string('country')->toString());
        $year = $request->integer('year', CarbonImmutable::today()->year);

        if (! self::validYear($year)) {
            abort(404);
        }

        $back = $this->screen->back(DictionaryTab::Holidays, ['country' => $country->alpha_code_2, 'year' => $year]);

        try {
            $saved = $sync->sync($country, $year);
        } catch (HolidaysUnavailable) {
            return $back->withErrors(['holiday' => PackageText::get('panel.dictionaries.source_unavailable')]);
        }

        return $back->with(StatusMessage::KEY, PackageText::get('panel.dictionaries.synced', ['count' => (string) $saved]));
    }

    private static function validYear(int $year): bool
    {
        return $year >= self::MIN_YEAR && $year <= self::MAX_YEAR;
    }
}
