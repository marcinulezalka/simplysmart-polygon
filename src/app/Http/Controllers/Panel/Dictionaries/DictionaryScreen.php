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

use Illuminate\Contracts\View\Factory as ViewFactory;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Redirector;
use Simplysmart\Polygon\Database\ColumnNames;
use Simplysmart\Polygon\Models\Dictionaries\Country;
use Simplysmart\Polygon\Panel\DictionaryTab;
use Simplysmart\Polygon\Panel\PanelScreen;
use Simplysmart\Polygon\Queries\Dictionaries\DefaultEntries;
use Simplysmart\Polygon\Zones\PolygonPermission;

/**
 * Wspólny ekran sekcji „Słowniki” panelu dla kontrolerów zakładek (jeden kontroler na słownik): widok
 * `polygon::panel.dictionaries` z danymi panelu, bieżącą zakładką i `canManage`, powrót do zakładki po zmianie
 * (DictionaryTab::routeName()) oraz kraj zakładek zależnych od kraju (święta, stawki VAT, jednostki miar) — z adresu
 * (`country`, aktywny), domyślnie kraj aplikacji.
 */
final readonly class DictionaryScreen
{
    public function __construct(
        private PanelScreen $screen,
        private DefaultEntries $defaults,
        private ViewFactory $views,
        private Redirector $redirect,
    ) {}

    /**
     * @param array<string, mixed> $data
     */
    public function show(Request $request, DictionaryTab $tab, array $data = []): View
    {
        return $this->views->make('polygon::panel.dictionaries', [
            ...$this->screen->data($request),
            'tab' => $tab,
            'canManage' => $this->screen->can(PolygonPermission::DictionariesManage),
            ...$data,
        ]);
    }

    /**
     * @param array<string, scalar> $query
     */
    public function back(DictionaryTab $tab, array $query = []): RedirectResponse
    {
        return $this->redirect->route($this->screen->route($tab->routeName()), $query);
    }

    /**
     * Aktywne kraje i kraj wybrany w adresie (`country`), domyślnie kraj aplikacji albo pierwszy aktywny.
     *
     * @return array{countries: Collection<int, Country>, country: Country|null}
     */
    public function countries(Request $request): array
    {
        $query = Country::query();
        $query->where(ColumnNames::IS_ACTIVE, true);
        $query->orderBy(ColumnNames::NAME);
        $countries = $query->get();
        $code = strtoupper($request->string('country')->toString());
        $country = $countries->first(static fn(Country $entry): bool => $entry->alpha_code_2 === $code) ?? $this->defaults->country() ?? $countries->first();

        return ['countries' => $countries, 'country' => $country];
    }

    /**
     * Aktywny kraj o kodzie ISO 3166-1 alfa-2 albo 404.
     */
    public function country(string $code): Country
    {
        return Country::query()->where('alpha_code_2', strtoupper($code))->where(ColumnNames::IS_ACTIVE, true)->first() ?? abort(404);
    }
}
