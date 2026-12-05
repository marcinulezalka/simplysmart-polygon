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
use Simplysmart\Polygon\Http\StatusMessage;
use Simplysmart\Polygon\Localization\Dictionary;
use Simplysmart\Polygon\Localization\DictionaryChangeRejected;
use Simplysmart\Polygon\Localization\DictionaryManagement;
use Simplysmart\Polygon\Localization\PackageText;
use Simplysmart\Polygon\Models\Dictionaries\Country;
use Simplysmart\Polygon\Models\Dictionaries\Currency;
use Simplysmart\Polygon\Models\Dictionaries\Language;
use Simplysmart\Polygon\Panel\DictionaryTab;
use Simplysmart\Polygon\Queries\Dictionaries\DictionaryList;

/**
 * Słownik wpisów włączanych przez administratora (kraje, języki, waluty — Localization\Dictionary), wspólny dla
 * CountryController, LanguageController i CurrencyController: lista z wyszukiwaniem (`q`, nazwa albo kod) i stanem
 * wpisów oraz włączenie albo wyłączenie wpisu (`dictionaries.manage`; bez wpisów domyślnych i języków interfejsu —
 * odmowa jako błąd nad treścią).
 */
final readonly class EntryDictionary
{
    public function __construct(
        private DictionaryScreen $screen,
        private DictionaryList $list,
        private DictionaryManagement $management,
    ) {}

    public function index(Request $request, Dictionary $dictionary): View
    {
        $search = mb_strtolower(trim($request->string('q')->toString()));
        $code = $dictionary->model()::codeColumn();
        $entries = $this->list->entries($dictionary);

        if ($search !== '') {
            $entries = $entries->filter(static fn(Country|Currency|Language $entry): bool => str_contains(mb_strtolower($entry->name), $search) || (is_string($value = $entry->getAttribute($code)) && str_contains(mb_strtolower($value), $search)));
        }

        return $this->screen->show($request, DictionaryTab::from($dictionary->value), ['entries' => $entries->values(), 'codeColumn' => $code, 'search' => $search]);
    }

    public function toggle(Dictionary $dictionary, string $code): RedirectResponse
    {
        $entry = $this->list->find($dictionary, $code) ?? abort(404);
        $back = $this->screen->back(DictionaryTab::from($dictionary->value));

        try {
            $this->management->setActive($entry, $entry->is_active !== true);
        } catch (DictionaryChangeRejected) {
            return $back->withErrors(['dictionary' => PackageText::get('panel.dictionaries.toggle_rejected')]);
        }

        return $back->with(StatusMessage::KEY, PackageText::get($entry->is_active ? 'panel.dictionaries.enabled' : 'panel.dictionaries.disabled', ['name' => $entry->name]));
    }
}
