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

namespace Simplysmart\Polygon\Queries\Tasks;

use Illuminate\Database\Eloquent\Builder;
use Simplysmart\Polygon\Database\ColumnNames;
use Simplysmart\Polygon\Enums\TaskStatus;
use Simplysmart\Polygon\Models\AccountTask;
use Simplysmart\Polygon\Tasks\TaskOwner;

/**
 * Zadania jednego konta (Tasks\TaskOwner): niewykonane (do sprawdzenia na końcu, dalej po numerze), ostatnio wykonane,
 * zadanie po tokenie i kolejny numer zgłoszenia.
 */
final class AccountTaskList
{
    /** Ile ostatnio wykonanych zadań pokazuje lista. */
    public const int RECENTLY_DONE = 20;

    /**
     * @return list<AccountTask>
     */
    public function unfinished(TaskOwner $owner): array
    {
        $open = array_values(array_filter(TaskStatus::cases(), static fn(TaskStatus $status): bool => ! $status->isClosed()));

        $query = $this->of($owner);
        $query->whereIn(ColumnNames::STATUS, array_map(static fn(TaskStatus $status): string => $status->value, $open));
        $query->orderByRaw(ColumnNames::STATUS . ' = ?', [TaskStatus::Check->value])->orderBy(AccountTask::ISSUE);

        return array_values($query->get()->all());
    }

    /**
     * @return list<AccountTask>
     */
    public function recentlyDone(TaskOwner $owner): array
    {
        $closed = array_values(array_filter(TaskStatus::cases(), static fn(TaskStatus $status): bool => $status->isClosed()));

        $query = $this->of($owner);
        $query->whereIn(ColumnNames::STATUS, array_map(static fn(TaskStatus $status): string => $status->value, $closed));
        $query->orderByDesc(AccountTask::COMPLETED_AT)->orderByDesc(AccountTask::ISSUE)->limit(self::RECENTLY_DONE);

        return array_values($query->get()->all());
    }

    public function find(TaskOwner $owner, string $token): ?AccountTask
    {
        $query = $this->of($owner);
        $query->where(ColumnNames::TOKEN, $token);

        return $query->first();
    }

    /**
     * Kolejny numer zgłoszenia konta (także po usuniętych zadaniach, więc numer się nie powtarza); wołać w transakcji.
     */
    public function nextIssue(TaskOwner $owner): int
    {
        $query = AccountTask::withTrashed();
        $query->where(AccountTask::ZONE, $owner->zone)->where(AccountTask::ACCOUNT_ID, $owner->accountId);
        $last = $query->lockForUpdate()->max(AccountTask::ISSUE);

        return (is_numeric($last) ? (int) $last : 0) + 1;
    }

    /**
     * @return Builder<AccountTask>
     */
    private function of(TaskOwner $owner): Builder
    {
        $query = AccountTask::query()->with('assignees');
        $query->where(AccountTask::ZONE, $owner->zone)->where(AccountTask::ACCOUNT_ID, $owner->accountId);

        return $query;
    }
}
