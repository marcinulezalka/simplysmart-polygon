{{-- Karta zadania na liście „Zadania” (panel/tasks.blade.php): numer, nazwa, stan, termin, tytuł, opis, adres strony,
commity i akcje zależne od stanu. Formularze zmiany treści i przekazania do sprawdzenia są w <details>, więc działają bez JS.
$task: Models\AccountTask, $maxCommits. --}}
@php($id = 'task-' . $task->token)
@php($done = $task->status->isDone())
<li class="pg-panel__entry pg-card pg-card--outlined" aria-labelledby="{{ $id }}-name">
    <div class="pg-panel__entry-head">
        <form method="POST" action="{{ route('polygon.tasks.toggle', ['task' => $task->token]) }}">
            @csrf
            <button @class(['pg-icon-button', 'pg-panel__task-toggle', 'is-done' => $done]) type="submit" aria-pressed="{{ $done ? 'true' : 'false' }}" aria-label="{{ text($done ? 'polygon::panel.tasks.reopen' : 'polygon::panel.tasks.mark_done', ['issue' => $task->issue]) }}" title="{{ text($done ? 'polygon::panel.tasks.reopen' : 'polygon::panel.tasks.mark_done', ['issue' => $task->issue]) }}"><x-polygon::icon name="check" /></button>
        </form>
        <div class="pg-panel__entry-text">
            <h3 class="pg-panel__entry-name pg-title-medium" id="{{ $id }}-name"><span class="pg-panel__muted">#{{ $task->issue }}</span> {{ $task->name }}</h3>
            <p class="pg-panel__entry-meta">
                <span @class(['pg-badge', 'pg-badge--' . $task->status->tone() => $task->status->tone() !== ''])>{{ $task->status->label() }}</span>
                @if ($task->kind() !== \Simplysmart\Polygon\Enums\TaskKind::Plain)
                    <span @class(['pg-badge', 'pg-badge--' . $task->kind()->tone() => $task->kind()->tone() !== ''])>{{ $task->kind()->label() }}</span>
                @endif
                @if ($task->due_on !== null && ! $done)
                    <span @class(['pg-badge', 'pg-badge--danger' => $task->due_on->isPast() && ! $task->due_on->isToday()])>{{ text('polygon::panel.tasks.due', ['date' => local_date($task->due_on, 'L')]) }}</span>
                @endif
                @if ($done && $task->completed_at !== null)
                    <span class="pg-panel__muted">{{ text('polygon::panel.tasks.completed', ['date' => local_date($task->completed_at, 'L LT')]) }}</span>
                @endif
            </p>
        </div>
    </div>
    @if ($task->title !== null)
        <p class="pg-panel__task-title">{{ $task->title }}</p>
    @endif
    @if ($task->description !== null)
        <p class="pg-panel__task-description">{{ $task->description }}</p>
    @endif
    @if ($task->sourceUrl() !== null)
        <p><a href="{{ $task->sourceUrl() }}">{{ text('polygon::panel.tasks.source') }}</a></p>
    @endif
    @if ($task->formValues() !== [])
        <details class="pg-panel__entry-details">
            <summary class="pg-button pg-button--text">{{ text('polygon::panel.tasks.form_values') }}</summary>
            <dl class="pg-panel__task-form-values">
                @foreach ($task->formValues() as $formField => $formValue)
                    <dt>{{ $formField }}</dt>
                    <dd>{{ $formValue }}</dd>
                @endforeach
            </dl>
        </details>
    @endif
    @if ($task->commits() !== [])
        <ul class="pg-panel__task-commits" aria-label="{{ text('polygon::panel.tasks.commits') }}">
            @foreach ($task->commits() as $commit)
                <li><a href="{{ $commit }}" rel="noopener noreferrer" target="_blank"><code>{{ \Illuminate\Support\Str::limit($commit, 80) }}</code><span class="pg-visually-hidden"> {{ text('polygon::panel.tasks.new_window') }}</span></a></li>
            @endforeach
        </ul>
    @endif
    @unless ($done)
        <div class="pg-panel__entry-actions">
            @if ($task->status === \Simplysmart\Polygon\Enums\TaskStatus::Open)
                <form method="POST" action="{{ route('polygon.tasks.start', ['task' => $task->token]) }}">
                    @csrf
                    <button class="pg-button pg-button--tonal" type="submit">{{ text('polygon::panel.tasks.start') }}</button>
                </form>
            @endif
            <details class="pg-panel__entry-details" @if (old('_check') === $task->token) open @endif>
                @php($checking = $task->status === \Simplysmart\Polygon\Enums\TaskStatus::Check)
                <summary class="pg-button pg-button--outlined">{{ text($checking ? 'polygon::panel.tasks.change_commits' : 'polygon::panel.tasks.submit_check') }}</summary>
                <form method="POST" action="{{ route('polygon.tasks.check', ['task' => $task->token]) }}" class="pg-panel__fields">
                    @csrf
                    <input type="hidden" name="_check" value="{{ $task->token }}">
                    <div @class(['pg-text-field', 'pg-text-field--invalid' => old('_check') === $task->token && $errors->any()])>
                        <textarea class="pg-text-field__input" id="{{ $id }}-commits" name="commits" rows="3" placeholder=" " aria-describedby="{{ $id }}-commits-hint">{{ old('_check') === $task->token ? old('commits') : implode("\n", $task->commits()) }}</textarea>
                        <label class="pg-text-field__label" for="{{ $id }}-commits">{{ text('polygon::panel.tasks.commits') }}</label>
                        <p class="pg-text-field__supporting" id="{{ $id }}-commits-hint">{{ text('polygon::panel.tasks.commits_hint', ['max' => $maxCommits]) }}</p>
                    </div>
                    <p><button class="pg-button" type="submit">{{ text($checking ? 'polygon::panel.tasks.save' : 'polygon::panel.tasks.submit_check') }}</button></p>
                </form>
            </details>
        </div>
    @endunless
    <details class="pg-panel__entry-details" @if (old('_task') === $task->token) open @endif>
        <summary class="pg-button pg-button--text"><x-polygon::icon name="edit" />{{ text('polygon::panel.tasks.edit') }}</summary>
        <form method="POST" action="{{ route('polygon.tasks.update', ['task' => $task->token]) }}" class="pg-panel__fields">
            @csrf
            @method('PUT')
            <input type="hidden" name="_task" value="{{ $task->token }}">
            @php($own = old('_task') === $task->token)
            <div @class(['pg-text-field', 'pg-text-field--invalid' => $own && $errors->has('name')])>
                <input class="pg-text-field__input" id="{{ $id }}-edit-name" name="name" value="{{ $own ? old('name') : $task->name }}" required maxlength="255" placeholder=" ">
                <label class="pg-text-field__label" for="{{ $id }}-edit-name">{{ text('polygon::panel.tasks.name') }}</label>
            </div>
            <div @class(['pg-text-field', 'pg-text-field--invalid' => $own && $errors->has('title')])>
                <input class="pg-text-field__input" id="{{ $id }}-edit-title" name="title" value="{{ $own ? old('title') : $task->title }}" maxlength="255" placeholder=" ">
                <label class="pg-text-field__label" for="{{ $id }}-edit-title">{{ text('polygon::panel.tasks.title') }}</label>
            </div>
            <div @class(['pg-text-field', 'pg-text-field--invalid' => $own && $errors->has('description')])>
                <textarea class="pg-text-field__input" id="{{ $id }}-edit-description" name="description" rows="4" maxlength="5000" placeholder=" ">{{ $own ? old('description') : $task->description }}</textarea>
                <label class="pg-text-field__label" for="{{ $id }}-edit-description">{{ text('polygon::panel.tasks.description') }}</label>
            </div>
            <div @class(['pg-text-field', 'pg-panel__date-field', 'pg-text-field--invalid' => $own && $errors->has('due_on')])>
                <input class="pg-text-field__input" id="{{ $id }}-edit-due" type="date" name="due_on" value="{{ $own ? old('due_on') : $task->due_on?->toDateString() }}" placeholder=" ">
                <label class="pg-text-field__label" for="{{ $id }}-edit-due">{{ text('polygon::panel.tasks.due_on') }}</label>
            </div>
            <p><button class="pg-button" type="submit"><x-polygon::icon name="save" />{{ text('polygon::panel.tasks.save') }}</button></p>
        </form>
        <form method="POST" action="{{ route('polygon.tasks.destroy', ['task' => $task->token]) }}">
            @csrf
            @method('DELETE')
            <button class="pg-button pg-button--text pg-panel__danger" type="submit">{{ text('polygon::panel.tasks.remove') }}</button>
        </form>
    </details>
</li>
