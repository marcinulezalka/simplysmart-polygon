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

namespace Simplysmart\Polygon\Queries\Organizations;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Simplysmart\Polygon\Database\ColumnNames;
use Simplysmart\Polygon\Database\LikePattern;
use Simplysmart\Polygon\Models\Organization;

/**
 * Wszystkie organizacje (także wyłączone, z liczbą członków w `members_count`) dla panelu: lista po nazwie, drzewo (organizacja z głębokością, w kolejności
 * drzewa, gałęzie po nazwie), wyszukiwanie i organizacja po tokenie.
 */
final class OrganizationList
{
    /** Najgłębsze drzewo (ochrona przed cyklem w danych). */
    private const int MAX_DEPTH = 16;

    /**
     * @return Collection<int, Organization>
     */
    public function all(): Collection
    {
        $query = Organization::query();
        $query->withCount('members')->orderBy(ColumnNames::NAME);

        return $query->get();
    }

    /**
     * Organizacje w kolejności drzewa z głębokością (0 — najwyższy poziom); organizacja z nadrzędną spoza listy trafia
     * na najwyższy poziom.
     *
     * @return list<array{organization: Organization, depth: int}>
     */
    public function tree(): array
    {
        $all = $this->all();
        $ids = $all->modelKeys();
        $children = [];

        foreach ($all as $organization) {
            $parent = $organization->getAttribute(ColumnNames::PARENT_ID);
            $children[is_int($parent) && in_array($parent, $ids, true) ? $parent : 0][] = $organization;
        }

        $rows = [];
        $walk = static function (int $parent, int $depth) use (&$walk, &$rows, $children): void {
            foreach ($children[$parent] ?? [] as $organization) {
                $rows[] = ['organization' => $organization, 'depth' => $depth];

                if ($depth < self::MAX_DEPTH) {
                    $walk($organization->id, $depth + 1);
                }
            }
        };
        $walk(0, 0);

        return $rows;
    }

    /**
     * Organizacje w kolejności drzewa, pod którymi (albo w których) można coś umieścić: aktywne, bez departamentów;
     * bez `$except` i jego gałęzi.
     *
     * @return list<array{organization: Organization, depth: int}>
     */
    public function placeable(?Organization $except = null): array
    {
        $rows = [];
        $skipBelow = null;

        foreach ($this->tree() as $row) {
            if ($skipBelow !== null && $row['depth'] > $skipBelow) {
                continue;
            }

            $skipBelow = null;

            if ($except !== null && $row['organization']->is($except)) {
                $skipBelow = $row['depth'];

                continue;
            }

            if ($row['organization']->getAttribute(ColumnNames::IS_ACTIVE) === true && ! $row['organization']->isDepartment()) {
                $rows[] = $row;
            }
        }

        return $rows;
    }

    /**
     * Organizacje (także wyłączone) pasujące do tekstu w nazwie, skrócie, NIP albo mieście, po nazwie; pusty tekst daje
     * pustą listę.
     *
     * @return Collection<int, Organization>
     */
    public function search(string $term, int $limit): Collection
    {
        $needle = LikePattern::contains($term);

        if ($needle === null) {
            return new Collection();
        }

        $query = Organization::query();
        $query->where(static function (Builder $match) use ($needle): void {
            foreach ([ColumnNames::NAME, 'short_name', 'nip', 'city'] as $column) {
                $match->orWhereRaw('LOWER(' . $column . ') LIKE ?', [$needle]);
            }
        });
        $query->orderBy(ColumnNames::NAME)->limit($limit);

        return $query->get();
    }

    public function find(string $token): ?Organization
    {
        $query = Organization::query();
        $query->where(ColumnNames::TOKEN, $token);

        return $query->first();
    }
}
