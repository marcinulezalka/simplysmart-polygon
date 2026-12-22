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

namespace Simplysmart\Polygon\Tests\Integration\Panel;

use Simplysmart\Polygon\Contracts\ZoneRegistry;
use Simplysmart\Polygon\Database\Seeders\HeroOrganizationSeeder;
use Simplysmart\Polygon\Enums\TaskKind;
use Simplysmart\Polygon\Enums\TaskStatus;
use Simplysmart\Polygon\Install\Installer;
use Simplysmart\Polygon\Models\AccountTask;
use Simplysmart\Polygon\Tasks\AccountTasks;
use Simplysmart\Polygon\Tasks\TaskOwner;
use Simplysmart\Polygon\Tests\Integration\Zones\ZoneTestCase;

/**
 * Sekcja „Zadania”: osobista lista TODO konta panelu — kolejne numery zgłoszeń (niepowtarzane po usunięciu), przejścia
 * stanu, linki do commitów (tylko https), zmiana treści i cudze zadania niedostępne.
 */
class PanelTasksTest extends ZoneTestCase
{
    use PanelAccounts;

    protected function setUp(): void
    {
        parent::setUp();

        config(['app.locale' => 'pl', 'polygon.locale.enabled' => ['pl']]);
        $this->seed(HeroOrganizationSeeder::class);
        $this->app->make(Installer::class)->install();
    }

    public function test_an_account_works_through_its_task_list(): void
    {
        $this->signedIn($this->polygonAccount(), 'polygon');
        $this->get(route('polygon.dashboard'))->assertOk()->assertSee('Zadania');
        $this->get(route('polygon.tasks.index'))->assertOk()->assertSee('Nie masz otwartych zadań.');

        $this->post(route('polygon.tasks.store'), ['name' => 'Sprawdzić wdrożenie'])->assertSessionHasNoErrors()->assertSessionHas('status', 'Dodano zadanie #1.');
        $this->post(route('polygon.tasks.store'), ['name' => 'Drugie'])->assertSessionHasNoErrors();
        $first = $this->task(1);
        $this->assertSame(TaskStatus::Open, $first->status);

        $this->post(route('polygon.tasks.start', ['task' => $first->token]))->assertSessionHasNoErrors();
        $this->assertSame(TaskStatus::InProgress, $this->task(1)->status);

        $this->post(route('polygon.tasks.check', ['task' => $first->token]), ['commits' => "http://example.com/c/1\n"])->assertSessionHasErrors('commit_list.0');
        $this->post(route('polygon.tasks.check', ['task' => $first->token]), ['commits' => "https://git.example.com/c/1\n\nhttps://git.example.com/c/1\nhttps://git.example.com/c/2"])->assertSessionHasNoErrors();
        $checked = $this->task(1);
        $this->assertSame(TaskStatus::Check, $checked->status);
        $this->assertSame(['https://git.example.com/c/1', 'https://git.example.com/c/2'], $checked->commits());

        $this->put(route('polygon.tasks.update', ['task' => $first->token]), ['name' => 'Sprawdzić wdrożenie 1.2', 'title' => 'Wydanie', 'description' => "Linia 1\nLinia 2", 'due_on' => '2030-01-15'])->assertSessionHasNoErrors();
        $edited = $this->task(1);
        $this->assertSame('Wydanie', $edited->title);
        $this->assertSame('2030-01-15', $edited->due_on?->toDateString());
        $this->put(route('polygon.tasks.update', ['task' => $first->token]), ['name' => '', 'due_on' => 'jutro'])->assertSessionHasErrors(['name', 'due_on']);

        $this->post(route('polygon.tasks.toggle', ['task' => $first->token]))->assertSessionHasNoErrors();
        $done = $this->task(1);
        $this->assertSame(TaskStatus::Done, $done->status);
        $this->assertNotNull($done->completed_at);
        $this->get(route('polygon.tasks.index'))->assertOk()->assertSee('Ostatnio wykonane')->assertSee('Sprawdzić wdrożenie 1.2')->assertSee('Do zrobienia (1)');

        $this->post(route('polygon.tasks.toggle', ['task' => $first->token]))->assertSessionHasNoErrors();
        $this->assertSame(TaskStatus::Open, $this->task(1)->status);
        $this->assertNull($this->task(1)->completed_at);

        $this->delete(route('polygon.tasks.destroy', ['task' => $this->task(2)->token]))->assertSessionHasNoErrors();
        $this->post(route('polygon.tasks.store'), ['name' => 'Trzecie'])->assertSessionHas('status', 'Dodano zadanie #3.');
    }

    public function test_tasks_of_another_account_are_not_reachable(): void
    {
        $this->signedIn($this->polygonAccount('Ala', 'ala@example.com'), 'polygon');
        $this->post(route('polygon.tasks.store'), ['name' => 'Moje'])->assertSessionHasNoErrors();
        $task = $this->task(1);

        $this->signedIn($this->support(), 'polygon');
        $this->get(route('polygon.tasks.index'))->assertOk()->assertDontSee('Moje');
        $this->post(route('polygon.tasks.toggle', ['task' => $task->token]))->assertNotFound();
        $this->delete(route('polygon.tasks.destroy', ['task' => $task->token]))->assertNotFound();
        $this->post(route('polygon.tasks.store'), ['name' => 'Wsparcie'])->assertSessionHas('status', 'Dodano zadanie #1.');
    }

    public function test_a_task_added_with_a_kind_and_form_values_shows_its_badge_and_data(): void
    {
        $account = $this->polygonAccount();
        $this->signedIn($account, 'polygon');
        $owner = TaskOwner::of($this->app->make(ZoneRegistry::class)->get('polygon'), $account);

        $task = $this->app->make(AccountTasks::class)->add($owner, 'Formularz pacjenta się nie zapisuje', 'https://aptis.ulmed.pl/edm/patients/create', TaskKind::Bug, ['pesel' => '44051401458', 'last_name' => 'Kowalski']);

        $this->assertSame(TaskKind::Bug, $task->kind());
        $this->assertSame(['pesel' => '44051401458', 'last_name' => 'Kowalski'], $task->formValues());
        $this->assertSame('https://aptis.ulmed.pl/edm/patients/create', $task->sourceUrl());
        $this->get(route('polygon.tasks.index'))->assertOk()
            ->assertSee('Błąd')
            ->assertSee('Formularz pacjenta się nie zapisuje')
            ->assertSee('Dane formularza w chwili zgłoszenia')
            ->assertSee('Kowalski');
    }

    private function task(int $issue): AccountTask
    {
        return AccountTask::query()->where(AccountTask::ISSUE, $issue)->firstOrFail();
    }
}
