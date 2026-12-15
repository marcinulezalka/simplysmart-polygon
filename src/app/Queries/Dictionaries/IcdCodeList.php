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
use Illuminate\Database\Eloquent\Collection;
use Simplysmart\Polygon\Database\ColumnNames;
use Simplysmart\Polygon\Database\LikePattern;
use Simplysmart\Polygon\Models\IcdCode;

/**
 * Słownik ICD-10: wyszukiwanie dla podpowiedzi stref (początek kodu albo fragment nazwy, najwyżej LIMIT pozycji) i
 * lista zakładki słowników panelu (wyszukiwanie, filtr aktywne / wycofane, stronicowanie po kodzie).
 */
final class IcdCodeList
{
    public const string ACTIVE = 'active';

    public const string WITHDRAWN = 'withdrawn';

    public const int LIMIT = 20;

    /**
     * Podpowiedzi pól rozpoznań: kod po początku (np. „I10”, tekst zaczyna się literą i cyfrą), inaczej nazwa po
     * fragmencie; pusty tekst — brak wyników.
     *
     * @return Collection<int, IcdCode>
     */
    public function find(string $term, string $system = IcdCode::ICD10, bool $onlyActive = true): Collection
    {
        $term = trim($term);

        if ($term === '') {
            return new Collection();
        }

        $query = $this->lookup($system, $onlyActive);

        if (preg_match('/^[A-Za-z]\d/', $term) === 1) {
            $query->where(IcdCode::CODE, 'like', strtoupper($term) . '%');
        } else {
            $query->where(ColumnNames::NAME, 'like', '%' . $term . '%');
        }

        $query->orderBy(IcdCode::CODE)->limit(self::LIMIT);

        return $query->get();
    }

    /**
     * Nazwa kodu ze słownika albo null, gdy słownik go nie zna (także wycofanych — podpowiedzi filtrują same).
     */
    public function nameOf(string $code, string $system = IcdCode::ICD10): ?string
    {
        $name = $this->lookup($system, onlyActive: false)->where(IcdCode::CODE, strtoupper(trim($code)))->value(ColumnNames::NAME);

        return is_string($name) ? $name : null;
    }

    /**
     * Lista zakładki słowników panelu: wyszukiwanie po kodzie albo nazwie, filtr aktywne / wycofane, po kodzie.
     *
     * @param string|null $state self::ACTIVE, self::WITHDRAWN albo null (wszystkie).
     *
     * @return LengthAwarePaginator<int, IcdCode>
     */
    public function page(string $term, ?string $state, int $perPage, string $system = IcdCode::ICD10): LengthAwarePaginator
    {
        $query = IcdCode::query()->where(IcdCode::SYSTEM, $system);
        $pattern = LikePattern::contains(trim($term));

        if ($pattern !== null) {
            $query->where(static function (Builder $search) use ($pattern): void {
                $search->where(IcdCode::CODE, 'like', $pattern);
                $search->orWhere(ColumnNames::NAME, 'like', $pattern);
            });
        }

        if ($state === self::ACTIVE || $state === self::WITHDRAWN) {
            $query->where(ColumnNames::IS_ACTIVE, $state === self::ACTIVE);
        }

        $query->orderBy(IcdCode::CODE);

        return $query->paginate($perPage)->withQueryString();
    }

    public function activeCount(string $system = IcdCode::ICD10): int
    {
        return IcdCode::query()->where(IcdCode::SYSTEM, $system)->where(ColumnNames::IS_ACTIVE, true)->count();
    }

    /**
     * @return Builder<IcdCode>
     */
    private function lookup(string $system, bool $onlyActive): Builder
    {
        $query = IcdCode::query()->where(IcdCode::SYSTEM, $system);

        if ($onlyActive) {
            $query->where(ColumnNames::IS_ACTIVE, true);
        }

        return $query;
    }
}
