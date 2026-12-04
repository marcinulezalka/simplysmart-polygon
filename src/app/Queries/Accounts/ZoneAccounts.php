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

namespace Simplysmart\Polygon\Queries\Accounts;

use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Simplysmart\Polygon\Auth\AccountColumns;
use Simplysmart\Polygon\Auth\EmailIndex;
use Simplysmart\Polygon\Database\ColumnNames;
use Simplysmart\Polygon\Database\LikePattern;
use Simplysmart\Polygon\Models\ZoneAccount;
use Simplysmart\Polygon\Zones\ZoneDefinition;

/**
 * Odczyt kont strefy: konto po adresie e-mail (przez `email_hash`, także usunięte — adres usuniętego konta zostaje
 * zajęty), strona listy do panelu (od najnowszych; wyszukiwanie po fragmencie nazwy albo dokładnym adresie e-mail —
 * adres jest szyfrowany, więc tylko przez indeks), liczba kont i konto po tokenie z adresu.
 */
final readonly class ZoneAccounts
{
    public function __construct(
        private EmailIndex $emails,
    ) {}

    public function findByEmail(ZoneDefinition $zone, string $email): ?ZoneAccount
    {
        $model = $zone->accountModel();

        return $model::withTrashed()->where(AccountColumns::EMAIL_HASH, $this->emails->of($email))->first();
    }

    /**
     * @return LengthAwarePaginator<int, ZoneAccount>
     */
    public function page(ZoneDefinition $zone, string $search, int $perPage): LengthAwarePaginator
    {
        $model = $zone->accountModel();
        $query = $model::query();
        $search = trim($search);
        $needle = LikePattern::contains($search);

        if ($needle !== null) {
            $query->where(function (Builder $match) use ($search, $needle): void {
                $match->whereRaw('LOWER(' . AccountColumns::NAME . ') LIKE ?', [$needle]);

                if (str_contains($search, '@')) {
                    $match->orWhere(AccountColumns::EMAIL_HASH, $this->emails->of($search));
                }
            });
        }

        $query->orderByDesc(ColumnNames::ID);

        return $query->paginate($perPage)->withQueryString();
    }

    public function count(ZoneDefinition $zone): int
    {
        $model = $zone->accountModel();

        return $model::query()->count();
    }

    public function find(ZoneDefinition $zone, string $token): ?ZoneAccount
    {
        $model = $zone->accountModel();

        return $model::query()->where(ColumnNames::TOKEN, $token)->first();
    }
}
