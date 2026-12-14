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

namespace Simplysmart\Polygon\Queries\Dictionaries;

use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Simplysmart\Polygon\Database\ColumnNames;
use Simplysmart\Polygon\Database\LikePattern;
use Simplysmart\Polygon\MedicinalProducts\MedicinalProductPackageQuote;
use Simplysmart\Polygon\Models\MedicinalProduct;
use Simplysmart\Polygon\Models\MedicinalProductPackage;

/**
 * Lista Rejestru Produktów Leczniczych: wyszukiwanie po nazwie handlowej, nazwie powszechnie stosowanej, kodzie ATC
 * i GTIN opakowania (cyfry po normalizacji), filtr aktywnych / wycofanych, stronicowanie po nazwie.
 */
final class MedicinalProductList
{
    public const string ACTIVE = 'active';

    public const string WITHDRAWN = 'withdrawn';

    /**
     * @param string|null $state self::ACTIVE, self::WITHDRAWN albo null (wszystkie).
     *
     * @return LengthAwarePaginator<int, MedicinalProduct>
     */
    public function page(string $term, ?string $state, int $perPage): LengthAwarePaginator
    {
        $query = MedicinalProduct::query();
        $query->withCount(['packages' => static function (Builder $packages): void {
            $packages->where(ColumnNames::IS_ACTIVE, true);
        }]);
        $pattern = LikePattern::contains($term);

        if ($pattern !== null) {
            $gtin = MedicinalProductPackageQuote::normalizeGtin($term);
            $query->where(static function (Builder $search) use ($pattern, $gtin): void {
                $search->where(ColumnNames::NAME, 'like', $pattern);
                $search->orWhere(MedicinalProduct::COMMON_NAME, 'like', $pattern);
                $search->orWhere(MedicinalProduct::ATC_CODES, 'like', $pattern);

                if ($gtin !== null && ctype_digit($gtin)) {
                    $search->orWhereHas('packages', static function (Builder $packages) use ($gtin): void {
                        $packages->where(MedicinalProductPackage::GTIN, $gtin);
                    });
                }
            });
        }

        if ($state === self::ACTIVE || $state === self::WITHDRAWN) {
            $query->where(ColumnNames::IS_ACTIVE, $state === self::ACTIVE);
        }

        $query->orderBy(ColumnNames::NAME)->orderBy(ColumnNames::ID);

        return $query->paginate($perPage)->withQueryString();
    }

    public function activeCount(): int
    {
        return MedicinalProduct::query()->where(ColumnNames::IS_ACTIVE, true)->count();
    }
}
