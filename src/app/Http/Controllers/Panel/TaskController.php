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

namespace Simplysmart\Polygon\Http\Controllers\Panel;

use Illuminate\Contracts\View\Factory as ViewFactory;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Redirector;
use Illuminate\Support\Carbon;
use Simplysmart\Polygon\Contracts\CurrentAccount;
use Simplysmart\Polygon\Contracts\CurrentZone;
use Simplysmart\Polygon\Enums\TaskStatus;
use Simplysmart\Polygon\Http\StatusMessage;
use Simplysmart\Polygon\Localization\PackageText;
use Simplysmart\Polygon\Models\AccountTask;
use Simplysmart\Polygon\Panel\PanelScreen;
use Simplysmart\Polygon\Queries\Tasks\AccountTaskList;
use Simplysmart\Polygon\Tasks\AccountTasks;
use Simplysmart\Polygon\Tasks\TaskOwner;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * Sekcja „Zadania” panelu: osobista lista TODO zalogowanego konta (Tasks\AccountTasks) — dodanie, zmiana treści,
 * rozpoczęcie, przekazanie do sprawdzenia z linkami do commitów, wykonanie (i cofnięcie) oraz usunięcie. Każde konto
 * panelu widzi i zmienia tylko swoje zadania, więc sekcja nie ma osobnego uprawnienia.
 */
final readonly class TaskController
{
    public const string INDEX = 'tasks.index';

    public function __construct(
        private PanelScreen $screen,
        private AccountTaskList $list,
        private AccountTasks $tasks,
        private CurrentZone $zone,
        private CurrentAccount $account,
        private ViewFactory $views,
        private Redirector $redirect,
    ) {}

    public function index(Request $request): View
    {
        $owner = $this->owner();

        return $this->views->make('polygon::panel.tasks', [
            ...$this->screen->data($request),
            'unfinished' => $this->list->unfinished($owner),
            'done' => $this->list->recentlyDone($owner),
            'maxCommits' => AccountTasks::MAX_COMMITS,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $request->validate(['name' => ['required', 'string', 'max:255']], [], PackageText::attributes('panel.tasks', ['name']));
        $task = $this->tasks->add($this->owner(), trim($request->string('name')->toString()));

        return $this->back(PackageText::get('panel.tasks.created', ['issue' => $task->issue]));
    }

    public function update(Request $request, string $task): RedirectResponse
    {
        $found = $this->task($task);
        $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'title' => ['nullable', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:5000'],
            'due_on' => ['nullable', 'date_format:Y-m-d'],
        ], [], PackageText::attributes('panel.tasks', ['name', 'title', 'description', 'due_on']));
        $due = $request->string('due_on')->toString();
        $this->tasks->edit($found, trim($request->string('name')->toString()), trim($request->string('title')->toString()), trim($request->string('description')->toString()), $due === '' ? null : Carbon::createFromFormat('Y-m-d', $due)?->startOfDay());

        return $this->back(PackageText::get('panel.tasks.updated', ['issue' => $found->issue]));
    }

    public function start(string $task): RedirectResponse
    {
        $found = $this->task($task);
        $this->tasks->start($found);

        return $this->back(PackageText::get('panel.tasks.moved', ['issue' => $found->issue, 'status' => TaskStatus::InProgress->label()]));
    }

    public function check(Request $request, string $task): RedirectResponse
    {
        $found = $this->task($task);
        $commits = array_values(array_filter(array_map(trim(...), preg_split('/\R/', $request->string('commits')->toString()) ?: [])));
        $request->merge(['commit_list' => $commits]);
        $request->validate([
            'commit_list' => ['array', 'max:' . AccountTasks::MAX_COMMITS],
            'commit_list.*' => ['string', 'max:500', 'url:https'],
        ], [], ['commit_list' => PackageText::get('panel.tasks.commits'), 'commit_list.*' => PackageText::get('panel.tasks.commit')]);
        $this->tasks->submitForCheck($found, $commits);

        return $this->back(PackageText::get('panel.tasks.moved', ['issue' => $found->issue, 'status' => TaskStatus::Check->label()]));
    }

    public function toggle(string $task): RedirectResponse
    {
        $found = $this->task($task);
        $this->tasks->toggleDone($found);

        return $this->back(PackageText::get('panel.tasks.moved', ['issue' => $found->issue, 'status' => $found->status->label()]));
    }

    public function destroy(string $task): RedirectResponse
    {
        $found = $this->task($task);
        $this->tasks->remove($found);

        return $this->back(PackageText::get('panel.tasks.removed', ['issue' => $found->issue]));
    }

    private function owner(): TaskOwner
    {
        return TaskOwner::of($this->zone->get(), $this->account->require());
    }

    private function task(string $token): AccountTask
    {
        return $this->list->find($this->owner(), $token) ?? throw new NotFoundHttpException();
    }

    private function back(string $message): RedirectResponse
    {
        return $this->redirect->route($this->screen->route(self::INDEX))->with(StatusMessage::KEY, $message);
    }

}
