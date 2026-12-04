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
 * Wyniki jednego zakresu wyszukiwarki panelu; `moreUrl` prowadzi do pełnej listy zakresu z tym samym tekstem (null —
 * zakres nie ma takiej listy), `more` mówi, że wyników jest więcej niż pokazanych.
 */
final readonly class SearchResultGroup
{
    /**
     * @param list<SearchResult> $results
     */
    public function __construct(
        public SearchScope $scope,
        public array $results,
        public bool $more = false,
        public ?string $moreUrl = null,
    ) {}

    /**
     * Grupa z wyników źródła szukanych z zapasem jednego (`$limit + 1`): pokazuje `$limit`, a nadmiar zamienia na `more`.
     *
     * @param list<SearchResult> $results
     */
    public static function of(SearchScope $scope, array $results, int $limit, ?string $moreUrl = null): self
    {
        return new self($scope, array_slice($results, 0, $limit), count($results) > $limit, $moreUrl);
    }
}
