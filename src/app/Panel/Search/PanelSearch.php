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

use Simplysmart\Polygon\Navigation\VisibleNavigationItem;
use Simplysmart\Polygon\Panel\PanelScreen;

/**
 * Wyszukiwarka panelu strefy `polygon` (docs/panel.md → „Wyszukiwarka”): sekcje panelu widoczne dla konta i źródła
 * danych (SearchSource) w zakresach, do których konto ma uprawnienie. Bez wybranego zakresu daje po kilka wyników
 * z każdego niepustego zakresu, z zakresem — do PAGE wyników. Tekst krótszy niż MIN_LENGTH znaków nie daje wyników.
 */
final readonly class PanelSearch
{
    public const int MIN_LENGTH = 2;

    /** Wyników w grupie bez wybranego zakresu. */
    public const int SUGGESTIONS = 5;

    /** Wyników w wybranym zakresie. */
    public const int PAGE = 50;

    /** @var array<string, SearchSource> */
    private array $sources;

    public function __construct(
        private PanelScreen $screen,
        OrganizationSearchSource $organizations,
        AdministratorSearchSource $administrators,
        DictionarySearchSource $dictionaries,
    ) {
        $sources = [];

        foreach ([$organizations, $administrators, $dictionaries] as $source) {
            foreach ($source->scopes() as $scope) {
                $sources[$scope->value] = $source;
            }
        }

        $this->sources = $sources;
    }

    /**
     * Zakresy, które konto może przeszukać, w kolejności wyników.
     *
     * @return list<SearchScope>
     */
    public function scopes(): array
    {
        return array_values(array_filter(SearchScope::cases(), fn(SearchScope $scope): bool => ($permission = $scope->permission()) === null || $this->screen->can($permission)));
    }

    /**
     * Niepuste grupy wyników dla tekstu `$term`; `$sections` — sekcje panelu widoczne dla konta (PanelScreen::data()).
     *
     * @param list<VisibleNavigationItem> $sections
     *
     * @return list<SearchResultGroup>
     */
    public function search(string $term, array $sections, ?SearchScope $only = null): array
    {
        $term = trim($term);

        if (mb_strlen($term) < self::MIN_LENGTH) {
            return [];
        }

        $limit = $only === null ? self::SUGGESTIONS : self::PAGE;
        $groups = [];

        foreach ($this->scopes() as $scope) {
            if ($only !== null && $scope !== $only) {
                continue;
            }

            $group = $scope === SearchScope::Pages ? $this->pages($term, $sections, $limit) : ($this->sources[$scope->value] ?? null)?->search($scope, $term, $limit);

            if ($group !== null && $group->results !== []) {
                $groups[] = $group;
            }
        }

        return $groups;
    }

    /**
     * @param list<VisibleNavigationItem> $sections
     */
    private function pages(string $term, array $sections, int $limit): SearchResultGroup
    {
        $needle = mb_strtolower($term);
        $results = [];

        foreach ($sections as $section) {
            if (str_contains(mb_strtolower($section->item->label . ' ' . $section->item->description), $needle)) {
                $results[] = new SearchResult($section->item->label, $section->url, $section->item->description);
            }
        }

        return SearchResultGroup::of(SearchScope::Pages, $results, $limit);
    }
}
