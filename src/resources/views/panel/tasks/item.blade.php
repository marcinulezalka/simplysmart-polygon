{{-- Wiersz zadania na liście „Zadania” (panel/tasks.blade.php) w Material Design 3: przełącznik wykonania na początku,
numer i nazwa (nagłówek), tytuł, opis, pigułki (stan zamkniętego zadania, rodzaj, termin, liczba commitów, przypisane osoby,
strona zgłoszenia, repozytorium), linki do commitów i działania. Główne działanie zależy od stanu (rozpoczęcie, wznowienie,
zgłoszenie do sprawdzenia); zatrzymanie, przerwanie, zakończenie bez wykonania i oznaczenie jako usunięte są w menu „więcej”
na końcu wiersza. Formularze sprawdzenia, przypisania i zmiany treści są w <details>, więc działają bez JS (JS panelu zamyka
tylko menu po kliknięciu obok i Escape). $task: Models\AccountTask, $maxCommits, $headingLevel (3 albo 4, domyślnie 3),
$assignable: list<array{account: Models\PolygonAccount, avatar: Profile\AvatarData}>. --}}
@php($id = 'task-' . $task->token)
@php($heading = 'h' . (in_array($headingLevel ?? 3, [3, 4], true) ? ($headingLevel ?? 3) : 3))
@php($done = $task->status->isDone())
@php($closed = $task->status->isClosed())
@php($stopped = $task->status === \Simplysmart\Polygon\Enums\TaskStatus::Stopped)
@php($open = $task->status === \Simplysmart\Polygon\Enums\TaskStatus::Open)
@php($checking = $task->status === \Simplysmart\Polygon\Enums\TaskStatus::Check)
@php($assignedIds = $task->assignees->pluck(\Simplysmart\Polygon\Database\ColumnNames::ID)->all())
@php($avatarsById = collect($assignable)->keyBy(fn(array $row): int => $row['account']->id))
@php($overdue = $task->due_on !== null && ! $closed && $task->due_on->isPast() && ! $task->due_on->isToday())
@php($dueToday = $task->due_on !== null && ! $closed && $task->due_on->isToday())
@php($hasMeta = $closed || $task->kind() !== \Simplysmart\Polygon\Enums\TaskKind::Plain || $task->due_on !== null || $task->sourceUrl() !== null || $task->repository_url !== null || $task->assignees->isNotEmpty())
@php($toggleLabel = text($done ? 'polygon::panel.tasks.reopen' : 'polygon::panel.tasks.mark_done', ['issue' => $task->issue]))
<li @class(['pg-task', 'is-closed' => $closed, 'is-done' => $done]) aria-labelledby="{{ $id }}-name">
    <form class="pg-task__toggle-form" method="POST" action="{{ route('polygon.tasks.toggle', ['task' => $task->token]) }}">
        @csrf
        <button @class(['pg-task__toggle', 'is-done' => $done]) type="submit" aria-label="{{ $toggleLabel }}" title="{{ $toggleLabel }}"><span class="pg-task__toggle-box"><x-polygon::icon name="check" /></span></button>
    </form>

    <div class="pg-task__body">
        <{{ $heading }} class="pg-task__name" id="{{ $id }}-name"><span class="pg-task__issue">#{{ $task->issue }}</span> {{ $task->name }}</{{ $heading }}>
        @if ($task->title !== null)
            <p class="pg-task__title">{{ $task->title }}</p>
        @endif
        @if ($task->description !== null)
            <p class="pg-task__description">{{ $task->description }}</p>
        @endif

        @if ($hasMeta)
        <ul class="pg-task__meta">
            @if ($closed)
                <li><span @class(['pg-badge', 'pg-badge--' . $task->status->tone() => $task->status->tone() !== ''])>@if ($done)<x-polygon::icon name="check" />@endif{{ $task->completed_at !== null ? text($done ? 'polygon::panel.tasks.completed' : 'polygon::panel.tasks.closed_as', ['status' => $task->status->label(), 'date' => local_date($task->completed_at, 'L LT')]) : $task->status->label() }}</span></li>
            @endif
            @if ($task->kind() !== \Simplysmart\Polygon\Enums\TaskKind::Plain)
                <li><span @class(['pg-badge', 'pg-badge--' . $task->kind()->tone() => $task->kind()->tone() !== ''])>{{ $task->kind()->label() }}</span></li>
            @endif
            @if ($task->due_on !== null && ! $closed)
                <li><span @class(['pg-task__chip', 'is-overdue' => $overdue, 'is-today' => $dueToday])><x-polygon::icon name="calendar" />{{ $overdue ? text('polygon::panel.tasks.overdue', ['date' => local_date($task->due_on, 'L')]) : ($dueToday ? text('polygon::panel.tasks.today') : text('polygon::panel.tasks.due', ['date' => local_date($task->due_on, 'L')])) }}</span></li>
            @endif
            @if ($task->sourceUrl() !== null)
                <li><a class="pg-task__chip pg-task__chip--link" href="{{ $task->sourceUrl() }}"><x-polygon::icon name="link" />{{ text('polygon::panel.tasks.source') }}</a></li>
            @endif
            @if ($task->repository_url !== null)
                <li><span class="pg-task__chip" title="{{ text('polygon::panel.tasks.repository_url') }}"><x-polygon::icon name="commit" /><span class="pg-visually-hidden">{{ text('polygon::panel.tasks.repository') }}: </span><code>{{ $task->repository_url }}</code></span></li>
            @endif
            @if ($task->assignees->isNotEmpty())
                <li><span class="pg-task__people" role="group" aria-label="{{ text('polygon::panel.tasks.assignees') }}">
                    @foreach ($task->assignees as $assignee)
                        @continue(! $avatarsById->has($assignee->id))
                        @php($assigneeAvatar = $avatarsById->get($assignee->id)['avatar'])
                        <span class="pg-task__person" title="{{ $assignee->name }}"><x-polygon::avatar class="size-6" :initials="$assigneeAvatar->initials" :photo="$assigneeAvatar->photo" :color="$assigneeAvatar->color" /><span class="pg-task__person-name">{{ $assignee->name }}</span></span>
                    @endforeach
                </span></li>
            @endif
        </ul>
        @endif

        @if ($task->commits() !== [])
            <ul class="pg-task__commits" aria-label="{{ text('polygon::panel.tasks.commits') }}">
                @foreach ($task->commits() as $commit)
                    <li><a href="{{ $commit }}" rel="noopener noreferrer" target="_blank"><x-polygon::icon name="commit" /><code>{{ \Illuminate\Support\Str::limit($commit, 80) }}</code><span class="pg-visually-hidden"> {{ text('polygon::panel.tasks.new_window') }}</span></a></li>
                @endforeach
            </ul>
        @endif

        @if ($task->formValues() !== [])
            <details class="pg-task__disclosure">
                <summary class="pg-task__disclosure-toggle"><x-polygon::icon name="chevron-down" />{{ text('polygon::panel.tasks.form_values') }}</summary>
                <dl class="pg-task__form-values">
                    @foreach ($task->formValues() as $formField => $formValue)
                        <dt>{{ $formField }}</dt>
                        <dd>{{ $formValue }}</dd>
                    @endforeach
                </dl>
            </details>
        @endif

        <div class="pg-task__actions">
            @if ($open)
                <form method="POST" action="{{ route('polygon.tasks.start', ['task' => $task->token]) }}">
                    @csrf
                    <button class="pg-button pg-button--tonal" type="submit"><x-polygon::icon name="play" />{{ text('polygon::panel.tasks.start') }}</button>
                </form>
            @elseif ($stopped)
                <form method="POST" action="{{ route('polygon.tasks.resume', ['task' => $task->token]) }}">
                    @csrf
                    <button class="pg-button pg-button--tonal" type="submit"><x-polygon::icon name="play" />{{ text('polygon::panel.tasks.resume') }}</button>
                </form>
            @endif

            @unless ($closed || $stopped)
                <details class="pg-task__panel" @if (old('_check') === $task->token) open @endif>
                    <summary class="pg-button pg-button--outlined"><x-polygon::icon name="{{ $checking ? 'commit' : 'send' }}" />{{ text($checking ? 'polygon::panel.tasks.change_commits' : 'polygon::panel.tasks.submit_check') }}</summary>
                    <form method="POST" action="{{ route('polygon.tasks.check', ['task' => $task->token]) }}" class="pg-task__form">
                        @csrf
                        <input type="hidden" name="_check" value="{{ $task->token }}">
                        <div @class(['pg-text-field', 'pg-text-field--invalid' => old('_check') === $task->token && $errors->any()])>
                            <textarea class="pg-text-field__input" id="{{ $id }}-commits" name="commits" rows="3" placeholder=" " aria-describedby="{{ $id }}-commits-hint">{{ old('_check') === $task->token ? old('commits') : implode("\n", $task->commits()) }}</textarea>
                            <label class="pg-text-field__label" for="{{ $id }}-commits">{{ text('polygon::panel.tasks.commits') }}</label>
                            <p class="pg-text-field__supporting" id="{{ $id }}-commits-hint">{{ text('polygon::panel.tasks.commits_hint', ['max' => $maxCommits]) }}</p>
                        </div>
                        <p class="pg-task__form-actions"><button class="pg-button" type="submit">{{ text($checking ? 'polygon::panel.tasks.save' : 'polygon::panel.tasks.submit_check') }}</button></p>
                    </form>
                </details>
            @endunless

            <details class="pg-task__panel" @if (old('_assign') === $task->token) open @endif>
                <summary class="pg-button pg-button--text"><x-polygon::icon name="people" />{{ text('polygon::panel.tasks.assignees') }}</summary>
                <form method="POST" action="{{ route('polygon.tasks.assignees', ['task' => $task->token]) }}" class="pg-task__form">
                    @csrf
                    @method('PUT')
                    <input type="hidden" name="_assign" value="{{ $task->token }}">
                    <fieldset class="pg-task__assignees">
                        <legend class="pg-panel__muted">{{ text('polygon::panel.tasks.assignees_hint') }}</legend>
                        @foreach ($assignable as $row)
                            <label class="pg-task__assignee">
                                <input class="pg-checkbox" type="checkbox" name="accounts[]" value="{{ $row['account']->id }}" @checked(in_array($row['account']->id, $assignedIds, true))>
                                <x-polygon::avatar class="size-8" :initials="$row['avatar']->initials" :photo="$row['avatar']->photo" :color="$row['avatar']->color" />
                                <span>{{ $row['account']->name }}</span>
                            </label>
                        @endforeach
                    </fieldset>
                    <p class="pg-task__form-actions"><button class="pg-button" type="submit">{{ text('polygon::panel.tasks.assign') }}</button></p>
                </form>
            </details>

            <details class="pg-task__panel" @if (old('_task') === $task->token) open @endif>
                <summary class="pg-button pg-button--text"><x-polygon::icon name="edit" />{{ text('polygon::panel.tasks.edit') }}</summary>
                <form method="POST" action="{{ route('polygon.tasks.update', ['task' => $task->token]) }}" class="pg-task__form">
                    @csrf
                    @method('PUT')
                    <input type="hidden" name="_task" value="{{ $task->token }}">
                    @php($own = old('_task') === $task->token)
                    <div @class(['pg-text-field', 'pg-text-field--invalid' => $own && $errors->has('name')])>
                        <input class="pg-text-field__input" id="{{ $id }}-edit-name" name="name" value="{{ $own ? old('name') : $task->name }}" required maxlength="255" placeholder=" ">
                        <label class="pg-text-field__label" for="{{ $id }}-edit-name">{{ text('polygon::panel.tasks.name') }}</label>
                    </div>
                    <div class="pg-task__form-row">
                        <div @class(['pg-text-field', 'pg-text-field--invalid' => $own && $errors->has('title')])>
                            <input class="pg-text-field__input" id="{{ $id }}-edit-title" name="title" value="{{ $own ? old('title') : $task->title }}" maxlength="255" placeholder=" ">
                            <label class="pg-text-field__label" for="{{ $id }}-edit-title">{{ text('polygon::panel.tasks.title') }}</label>
                        </div>
                        <div @class(['pg-text-field', 'pg-text-field--invalid' => $own && $errors->has('due_on')])>
                            <input class="pg-text-field__input" id="{{ $id }}-edit-due" type="date" name="due_on" value="{{ $own ? old('due_on') : $task->due_on?->toDateString() }}" placeholder=" ">
                            <label class="pg-text-field__label" for="{{ $id }}-edit-due">{{ text('polygon::panel.tasks.due_on') }}</label>
                        </div>
                    </div>
                    <div @class(['pg-text-field', 'pg-text-field--invalid' => $own && $errors->has('repository_url')])>
                        <input class="pg-text-field__input" id="{{ $id }}-edit-repository-url" name="repository_url" value="{{ $own ? old('repository_url') : $task->repository_url }}" maxlength="255" placeholder=" ">
                        <label class="pg-text-field__label" for="{{ $id }}-edit-repository-url">{{ text('polygon::panel.tasks.repository_url') }}</label>
                    </div>
                    <div @class(['pg-text-field', 'pg-text-field--invalid' => $own && $errors->has('description')])>
                        <textarea class="pg-text-field__input" id="{{ $id }}-edit-description" name="description" rows="4" maxlength="5000" placeholder=" ">{{ $own ? old('description') : $task->description }}</textarea>
                        <label class="pg-text-field__label" for="{{ $id }}-edit-description">{{ text('polygon::panel.tasks.description') }}</label>
                    </div>
                    <p class="pg-task__form-actions"><button class="pg-button" type="submit"><x-polygon::icon name="save" />{{ text('polygon::panel.tasks.save') }}</button></p>
                </form>
                <form class="pg-task__remove" method="POST" action="{{ route('polygon.tasks.destroy', ['task' => $task->token]) }}">
                    @csrf
                    @method('DELETE')
                    <button class="pg-button pg-button--text pg-panel__danger" type="submit"><x-polygon::icon name="delete" />{{ text('polygon::panel.tasks.remove') }}</button>
                </form>
            </details>
        </div>
    </div>

    @unless ($closed)
        <details class="pg-task__more" data-pg-task-menu>
            <summary class="pg-icon-button" aria-label="{{ text('polygon::panel.tasks.more', ['issue' => $task->issue]) }}" title="{{ text('polygon::panel.tasks.more', ['issue' => $task->issue]) }}"><x-polygon::icon name="more-vert" /></summary>
            <ul class="pg-menu pg-task__menu" aria-label="{{ text('polygon::panel.tasks.state_actions') }}">
                @unless ($stopped)
                    <li>
                        <form method="POST" action="{{ route('polygon.tasks.stop', ['task' => $task->token]) }}">
                            @csrf
                            <button class="pg-menu__item" type="submit"><x-polygon::icon name="pause" />{{ text('polygon::panel.tasks.stop') }}</button>
                        </form>
                    </li>
                @endunless
                <li>
                    <form method="POST" action="{{ route('polygon.tasks.terminate', ['task' => $task->token]) }}">
                        @csrf
                        <button class="pg-menu__item" type="submit"><x-polygon::icon name="block" />{{ text('polygon::panel.tasks.terminate') }}</button>
                    </form>
                </li>
                <li>
                    <form method="POST" action="{{ route('polygon.tasks.wont-fix', ['task' => $task->token]) }}">
                        @csrf
                        <button class="pg-menu__item" type="submit"><x-polygon::icon name="close" />{{ text('polygon::panel.tasks.wont_fix') }}</button>
                    </form>
                </li>
                <li class="pg-task__menu-divider" aria-hidden="true"></li>
                <li>
                    <form method="POST" action="{{ route('polygon.tasks.mark-deleted', ['task' => $task->token]) }}">
                        @csrf
                        <button class="pg-menu__item pg-task__menu-danger" type="submit"><x-polygon::icon name="delete" />{{ text('polygon::panel.tasks.mark_deleted') }}</button>
                    </form>
                </li>
            </ul>
        </details>
    @endunless
</li>
