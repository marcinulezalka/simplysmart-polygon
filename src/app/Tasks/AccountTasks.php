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

namespace Simplysmart\Polygon\Tasks;

use Illuminate\Database\ConnectionInterface;
use Illuminate\Support\Carbon;
use Simplysmart\Polygon\Database\ColumnNames;
use Simplysmart\Polygon\Enums\TaskKind;
use Simplysmart\Polygon\Enums\TaskStatus;
use Simplysmart\Polygon\Models\AccountTask;
use Simplysmart\Polygon\Queries\Tasks\AccountTaskList;

/**
 * Osobista lista TODO konta (docs/panel.md → „Zadania”): dodanie z kolejnym numerem zgłoszenia, zmiana treści i przejścia
 * stanu (Enums\TaskStatus) — otwarte → w toku → do sprawdzenia (z linkami do commitów) → wykonane; wykonane wraca do
 * otwartych. Panel strefy `polygon` daje ją każdemu kontu panelu; inna strefa może użyć tej samej usługi z własnym
 * ekranem (TaskOwner::of()).
 */
final readonly class AccountTasks
{
    /** Najwięcej linków do commitów przy jednym zadaniu. */
    public const int MAX_COMMITS = 10;

    public function __construct(
        private AccountTaskList $tasks,
        private ConnectionInterface $db,
    ) {}

    /**
     * @param array<string, string> $formValues Pola formularza w chwili zgłoszenia (nazwa => wartość); puste — brak.
     */
    public function add(TaskOwner $owner, string $name, ?string $sourceUrl = null, ?TaskKind $kind = null, array $formValues = []): AccountTask
    {
        return $this->db->transaction(function () use ($owner, $name, $sourceUrl, $kind, $formValues): AccountTask {
            $attributes = array_filter([
                AccountTask::SOURCE_URL => $sourceUrl,
                AccountTask::KIND => $kind !== null && $kind !== TaskKind::Plain ? $kind->value : null,
                AccountTask::FORM_VALUES => $formValues === [] ? null : $formValues,
            ], static fn(mixed $value): bool => $value !== null);

            $task = new AccountTask();
            $task->forceFill([
                ColumnNames::NAME => $name,
                ColumnNames::IS_ACTIVE => true,
                AccountTask::ZONE => $owner->zone,
                AccountTask::ACCOUNT_ID => $owner->accountId,
                AccountTask::ISSUE => $this->tasks->nextIssue($owner),
                ColumnNames::STATUS => TaskStatus::Open,
                ColumnNames::JSON_ATTRIBUTES => $attributes === [] ? null : $attributes,
            ])->save();

            return $task;
        });
    }

    /**
     * Zmiana treści: nazwa oraz opcjonalny tytuł, opis i termin (pusty — brak); stan i numer zostają.
     */
    public function edit(AccountTask $task, string $name, ?string $title, ?string $description, ?Carbon $dueOn): AccountTask
    {
        $task->forceFill([
            ColumnNames::NAME => $name,
            AccountTask::TITLE => $title === '' ? null : $title,
            AccountTask::DESCRIPTION => $description === '' ? null : $description,
            AccountTask::DUE_ON => $dueOn,
        ])->save();

        return $task;
    }

    public function start(AccountTask $task): AccountTask
    {
        return $this->move($task, TaskStatus::InProgress);
    }

    /**
     * Zadanie zrobione i zacommitowane czeka na sprawdzenie wdrożenia z linkami do commitów (bez powtórzeń, najwyżej
     * MAX_COMMITS).
     *
     * @param list<string> $commits
     */
    public function submitForCheck(AccountTask $task, array $commits): AccountTask
    {
        $commits = array_slice(array_values(array_unique($commits)), 0, self::MAX_COMMITS);
        $task->forceFill([AccountTask::COMMITS => $commits === [] ? null : $commits]);

        return $this->move($task, TaskStatus::Check);
    }

    /**
     * Wykonane zadanie wraca do otwartych, każde inne staje się wykonane.
     */
    public function toggleDone(AccountTask $task): AccountTask
    {
        return $this->move($task, $task->status->isDone() ? TaskStatus::Open : TaskStatus::Done);
    }

    public function remove(AccountTask $task): void
    {
        $task->delete();
    }

    private function move(AccountTask $task, TaskStatus $status): AccountTask
    {
        $task->forceFill([
            ColumnNames::STATUS => $status,
            AccountTask::COMPLETED_AT => $status->isDone() ? Carbon::now() : null,
        ])->save();

        return $task;
    }
}
