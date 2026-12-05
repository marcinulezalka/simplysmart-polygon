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

use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Simplysmart\Polygon\Panel\DictionaryTab;
use Simplysmart\Polygon\Queries\Dictionaries\MeasureUnits;

/**
 * Zakładka „Jednostki miar” słowników panelu (`dictionaries.view`, tylko podgląd): jednostki kraju (`country`) —
 * symbol, nazwa, rodzaj, kod UN/ECE i stan (Queries\Dictionaries\MeasureUnits).
 */
final readonly class MeasureUnitController
{
    public function __construct(
        private DictionaryScreen $screen,
    ) {}

    public function index(Request $request, MeasureUnits $units): View
    {
        $countries = $this->screen->countries($request);

        return $this->screen->show($request, DictionaryTab::MeasureUnits, [...$countries, 'units' => $countries['country'] === null ? collect() : $units->forCountry($countries['country'])]);
    }
}
