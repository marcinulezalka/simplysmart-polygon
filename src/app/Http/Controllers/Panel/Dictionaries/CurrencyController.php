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
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Simplysmart\Polygon\Localization\Dictionary;

/**
 * Zakładka „Waluty” słowników panelu: lista z wyszukiwaniem (`dictionaries.view`) i włączanie wpisów
 * (`dictionaries.manage`) — EntryDictionary.
 */
final readonly class CurrencyController
{
    public function __construct(
        private EntryDictionary $entries,
    ) {}

    public function index(Request $request): View
    {
        return $this->entries->index($request, Dictionary::Currencies);
    }

    public function toggle(string $code): RedirectResponse
    {
        return $this->entries->toggle(Dictionary::Currencies, $code);
    }
}
