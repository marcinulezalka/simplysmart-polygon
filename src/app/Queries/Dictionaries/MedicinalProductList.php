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
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Support\Carbon;
use Simplysmart\Polygon\Database\ColumnNames;
use Simplysmart\Polygon\Database\LikePattern;
use Simplysmart\Polygon\MedicinalProducts\MedicinalProductPackageQuote;
use Simplysmart\Polygon\Models\MedicinalProduct;
use Simplysmart\Polygon\Models\MedicinalProductPackage;

/**
 * Lista Rejestru Produktów Leczniczych: wyszukiwanie po nazwie handlowej, nazwie powszechnie stosowanej, kodzie ATC
 * i GTIN opakowania (cyfry po normalizacji), filtr aktywnych / wycofanych, stronicowanie po nazwie. Rejestr nie wycofuje
 * (`is_active`) pozwolenia, którego sam termin ważności minął — lista pomija więc zawsze pozwolenia przeterminowane
 * (`authorisation_validity` to data w przeszłości) i zawieszone, niezależnie od filtru stanu.
 */
final class MedicinalProductList
{
    public const string ACTIVE = 'active';

    public const string WITHDRAWN = 'withdrawn';

    private const string SUSPENDED = 'zawieszon';

    /** Wzorzec LIKE daty RRRR-MM-DD (dowolny znak na miejscu cyfry) — przenośny między MySQL i SQLite, REGEXP nie jest. */
    private const string DATE_PATTERN = '____-__-__';

    /**
     * @param string|null $state self::ACTIVE, self::WITHDRAWN albo null (wszystkie).
     *
     * @return LengthAwarePaginator<int, MedicinalProduct>
     */
    public function page(string $term, ?string $state, int $perPage): LengthAwarePaginator
    {
        $query = MedicinalProduct::query();
        $query->with(['packages' => static function (Relation $packages): void {
            $packages->where(ColumnNames::IS_ACTIVE, true)->orderBy(ColumnNames::NAME);
        }]);
        $this->whereNotExpired($query);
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
        $query = MedicinalProduct::query()->where(ColumnNames::IS_ACTIVE, true);
        $this->whereNotExpired($query);

        return $query->count();
    }

    /**
     * Pomija pozwolenia zawieszone i z datą ważności w przeszłości; brak daty (np. „Bezterminowe”) przechodzi.
     *
     * @param Builder<MedicinalProduct> $query
     */
    private function whereNotExpired(Builder $query): void
    {
        $today = Carbon::today()->toDateString();

        $query->where(static function (Builder $notSuspended): void {
            $notSuspended->whereNull(MedicinalProduct::AUTHORISATION_VALIDITY);
            $notSuspended->orWhere(MedicinalProduct::AUTHORISATION_VALIDITY, 'not like', '%' . self::SUSPENDED . '%');
        });
        $query->where(static function (Builder $notExpired) use ($today): void {
            $notExpired->whereNull(MedicinalProduct::AUTHORISATION_VALIDITY);
            $notExpired->orWhere(MedicinalProduct::AUTHORISATION_VALIDITY, 'not like', self::DATE_PATTERN);
            $notExpired->orWhere(MedicinalProduct::AUTHORISATION_VALIDITY, '>=', $today);
        });
    }
}
