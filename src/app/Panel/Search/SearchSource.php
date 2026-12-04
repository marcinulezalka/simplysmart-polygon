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

/**
 * Źródło wyników wyszukiwarki panelu dla swoich zakresów (Panel\Search\PanelSearch). Uprawnienia sprawdza wyszukiwarka
 * (SearchScope::permission()), więc źródło tylko szuka. Szuka co najwyżej `$limit + 1` wyników, żeby grupa wiedziała,
 * czy jest ich więcej.
 */
interface SearchSource
{
    /**
     * @return list<SearchScope>
     */
    public function scopes(): array;

    public function search(SearchScope $scope, string $term, int $limit): SearchResultGroup;
}
