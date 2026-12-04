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

use Illuminate\Database\Eloquent\Collection;
use Simplysmart\Polygon\Database\ColumnNames;
use Simplysmart\Polygon\Models\OrganizationUnitType;

/**
 * Typy jednostek dla panelu: wszystkie w kolejności listy z liczbą jednostek (`units_count`), włączone (do wyboru)
 * i typ po tokenie.
 */
final class OrganizationUnitTypeList
{
    /**
     * @return Collection<int, OrganizationUnitType>
     */
    public function all(): Collection
    {
        $query = OrganizationUnitType::query();
        $query->withCount('units')->orderBy(ColumnNames::SORT_ORDER)->orderBy(ColumnNames::NAME);

        return $query->get();
    }

    /**
     * @return Collection<int, OrganizationUnitType>
     */
    public function active(): Collection
    {
        $query = OrganizationUnitType::query();
        $query->where(ColumnNames::IS_ACTIVE, true)->orderBy(ColumnNames::SORT_ORDER)->orderBy(ColumnNames::NAME);

        return $query->get();
    }

    public function find(string $token): ?OrganizationUnitType
    {
        $query = OrganizationUnitType::query();
        $query->where(ColumnNames::TOKEN, $token);

        return $query->first();
    }
}
