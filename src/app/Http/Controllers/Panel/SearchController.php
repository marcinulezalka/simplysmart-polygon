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

namespace Simplysmart\Polygon\Http\Controllers\Panel;

use Illuminate\Contracts\View\Factory as ViewFactory;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Simplysmart\Polygon\Panel\PanelScreen;
use Simplysmart\Polygon\Panel\Search\PanelSearch;
use Simplysmart\Polygon\Panel\Search\SearchScope;

/**
 * Wyszukiwarka panelu (pole w górnym pasku): wyniki Panel\Search\PanelSearch dla tekstu `q`, wszystkie zakresy albo
 * jeden (`scope`). Dostępna dla każdego konta panelu — zakresy bez uprawnienia konta pomija sama wyszukiwarka.
 */
final readonly class SearchController
{
    public const string INDEX = 'search';

    public function __construct(
        private PanelScreen $screen,
        private PanelSearch $search,
        private ViewFactory $views,
    ) {}

    public function __invoke(Request $request): View
    {
        $data = $this->screen->data($request);
        $term = trim($request->string('q')->toString());
        $scopes = $this->search->scopes();
        $scope = SearchScope::tryFrom($request->string('scope')->toString());
        $scope = in_array($scope, $scopes, true) ? $scope : null;

        return $this->views->make('polygon::panel.search', [
            ...$data,
            'term' => $term,
            'scope' => $scope,
            'scopes' => $scopes,
            'groups' => $this->search->search($term, $data['sections'], $scope),
            'tooShort' => $term !== '' && mb_strlen($term) < PanelSearch::MIN_LENGTH,
        ]);
    }
}
