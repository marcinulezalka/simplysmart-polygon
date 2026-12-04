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
use Simplysmart\Polygon\Http\Controllers\Panel\OrganizationController;
use Simplysmart\Polygon\Localization\PackageText;
use Simplysmart\Polygon\Models\Organization;
use Simplysmart\Polygon\Panel\PanelScreen;
use Simplysmart\Polygon\Queries\Organizations\OrganizationList;

/**
 * Organizacje do wyszukiwarki panelu: po nazwie, skrócie, NIP albo mieście, z adresem w opisie.
 */
final readonly class OrganizationSearchSource implements SearchSource
{
    public function __construct(
        private OrganizationList $organizations,
        private PanelScreen $screen,
        private UrlGenerator $url,
    ) {}

    public function scopes(): array
    {
        return [SearchScope::Organizations];
    }

    public function search(SearchScope $scope, string $term, int $limit): SearchResultGroup
    {
        $results = array_map(fn(Organization $organization): SearchResult => new SearchResult(
            $organization->name,
            $this->url->route($this->screen->route(OrganizationController::SHOW), ['organization' => $organization->token]),
            $organization->address(),
            $organization->is_active ? null : PackageText::get('panel.search.inactive'),
        ), array_values($this->organizations->search($term, $limit + 1)->all()));

        return SearchResultGroup::of($scope, $results, $limit);
    }
}
