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

namespace Simplysmart\Polygon\Panel\Search;

use Illuminate\Contracts\Routing\UrlGenerator;
use Illuminate\Database\Eloquent\Collection;
use Simplysmart\Polygon\Http\Controllers\Panel\DictionaryController;
use Simplysmart\Polygon\Localization\PackageText;
use Simplysmart\Polygon\Models\Dictionaries\Country;
use Simplysmart\Polygon\Models\Dictionaries\Currency;
use Simplysmart\Polygon\Models\Dictionaries\Language;
use Simplysmart\Polygon\Panel\DictionaryTab;
use Simplysmart\Polygon\Panel\PanelScreen;
use Simplysmart\Polygon\Queries\Dictionaries\DictionarySearch;

/**
 * Kraje, języki i waluty do wyszukiwarki panelu (Queries\Dictionaries\DictionarySearch: kod, nazwa i tłumaczenia);
 * wynik prowadzi do zakładki słownika przefiltrowanej po kodzie wpisu.
 */
final readonly class DictionarySearchSource implements SearchSource
{
    public function __construct(
        private DictionarySearch $dictionaries,
        private PanelScreen $screen,
        private UrlGenerator $url,
    ) {}

    public function scopes(): array
    {
        return [SearchScope::Countries, SearchScope::Languages, SearchScope::Currencies];
    }

    public function search(SearchScope $scope, string $term, int $limit): SearchResultGroup
    {
        [$tab, $entries] = match ($scope) {
            SearchScope::Countries => [DictionaryTab::Countries, $this->dictionaries->countries($term, $limit + 1)],
            SearchScope::Languages => [DictionaryTab::Languages, $this->dictionaries->languages($term, $limit + 1)],
            default => [DictionaryTab::Currencies, $this->dictionaries->currencies($term, $limit + 1)],
        };

        return SearchResultGroup::of($scope, $this->results($tab, $entries), $limit, $this->tab($tab, $term));
    }

    /**
     * @param Collection<int, Country>|Collection<int, Currency>|Collection<int, Language> $entries
     *
     * @return list<SearchResult>
     */
    private function results(DictionaryTab $tab, Collection $entries): array
    {
        $results = [];

        foreach ($entries as $entry) {
            $code = $entry->getAttribute($entry::codeColumn());
            $code = is_string($code) ? $code : '';
            $results[] = new SearchResult($entry->name, $this->tab($tab, $code), $code, $entry->is_active ? null : PackageText::get('panel.search.inactive'));
        }

        return $results;
    }

    private function tab(DictionaryTab $tab, string $search): string
    {
        return $this->url->route($this->screen->route(DictionaryController::INDEX), ['tab' => $tab->value, 'q' => $search]);
    }
}
