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
use Simplysmart\Polygon\Contracts\CurrentZone;
use Simplysmart\Polygon\Http\Controllers\Panel\AdministratorController;
use Simplysmart\Polygon\Panel\PanelScreen;
use Simplysmart\Polygon\Queries\Accounts\ZoneAccounts;

/**
 * Konta strefy `polygon` (administratorzy) do wyszukiwarki panelu: po imieniu i nazwisku albo pełnym adresie e-mail
 * (adresy są w bazie tylko jako skrót), wynik prowadzi do listy administratorów z tym kontem.
 */
final readonly class AdministratorSearchSource implements SearchSource
{
    public function __construct(
        private ZoneAccounts $accounts,
        private CurrentZone $zone,
        private PanelScreen $screen,
        private UrlGenerator $url,
    ) {}

    public function scopes(): array
    {
        return [SearchScope::Administrators];
    }

    public function search(SearchScope $scope, string $term, int $limit): SearchResultGroup
    {
        $page = $this->accounts->page($this->zone->get(), $term, $limit);
        $list = $this->url->route($this->screen->route(AdministratorController::INDEX));
        $results = [];

        foreach ($page->items() as $account) {
            $results[] = new SearchResult($account->displayName(), $list . '?' . http_build_query(['q' => $account->displayName()]), $account->emailAddress());
        }

        return new SearchResultGroup($scope, $results, $page->total() > $limit, $list . '?' . http_build_query(['q' => $term]));
    }
}
