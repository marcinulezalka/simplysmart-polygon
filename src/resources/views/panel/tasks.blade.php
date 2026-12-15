{{-- Sekcja „Zadania” (Http\Controllers\Panel\TaskController): osobista lista TODO konta w Material Design 3 — pole dodania
zadania, pasek stanów (odnośniki do grup z liczbą zadań), niewykonane zadania pogrupowane według stanu (w toku, do sprawdzenia,
otwarte, zatrzymane) i ostatnio wykonane/zamknięte z cofnięciem. Wiersz zadania: panel/tasks/item.blade.php; style: `.pg-tasks*`
w resources/scss/polygon/panel.scss. $unfinished, $done: list<Models\AccountTask>, $maxCommits,
$assignable: list<array{account: Models\PolygonAccount, avatar: Profile\AvatarData}>. --}}
@extends('polygon::layouts.panel')

@section('title', text('polygon::panel.sections.tasks.label'))

@php($groups = collect($unfinished)->groupBy(fn(\Simplysmart\Polygon\Models\AccountTask $task): string => $task->status->value))
@php($tone = fn(\Simplysmart\Polygon\Enums\TaskStatus $status): string => $status === \Simplysmart\Polygon\Enums\TaskStatus::Check ? 'tertiary' : $status->tone())
@php($groupOrder = [\Simplysmart\Polygon\Enums\TaskStatus::InProgress, \Simplysmart\Polygon\Enums\TaskStatus::Check, \Simplysmart\Polygon\Enums\TaskStatus::Open, \Simplysmart\Polygon\Enums\TaskStatus::Stopped])

@section('content')
    <div class="pg-tasks">
        <p class="pg-panel__lead pg-body-large">{{ text('polygon::panel.tasks.lead') }}</p>

        <form class="pg-tasks__composer" method="POST" action="{{ route('polygon.tasks.store') }}" aria-label="{{ text('polygon::panel.tasks.composer') }}">
            @csrf
            <div @class(['pg-text-field', 'pg-text-field--leading', 'pg-tasks__composer-field', 'pg-text-field--invalid' => $errors->has('name') && ! old('_task')])>
                <span class="pg-text-field__leading"><x-polygon::icon name="add" /></span>
                <input class="pg-text-field__input" id="task-new" name="name" value="{{ old('_task') ? '' : old('name') }}" required maxlength="255" autocomplete="off" placeholder=" ">
                <label class="pg-text-field__label" for="task-new">{{ text('polygon::panel.tasks.new') }}</label>
            </div>
            <button class="pg-button pg-tasks__composer-submit" type="submit">{{ text('polygon::panel.tasks.add') }}</button>
        </form>

        <div class="pg-tasks__overview">
            <h2 class="pg-tasks__heading pg-title-large" id="tasks-unfinished">{{ text('polygon::panel.tasks.unfinished', ['count' => count($unfinished)]) }}</h2>
            @if ($unfinished !== [] || $done !== [])
                <nav class="pg-tasks__states" aria-label="{{ text('polygon::panel.tasks.overview') }}">
                    <ul>
                        @foreach ($groupOrder as $status)
                            @continue(! $groups->has($status->value))
                            <li><a class="pg-tasks__state" href="#tasks-{{ $status->value }}" data-tone="{{ $tone($status) }}"><span class="pg-tasks__dot" aria-hidden="true"></span>{{ $status->label() }}<span class="pg-tasks__state-count">{{ $groups->get($status->value)->count() }}</span></a></li>
                        @endforeach
                        @if ($done !== [])
                            <li><a class="pg-tasks__state" href="#tasks-done" data-tone="success"><span class="pg-tasks__dot" aria-hidden="true"></span>{{ text('polygon::panel.tasks.recently_done') }}<span class="pg-tasks__state-count">{{ count($done) }}</span></a></li>
                        @endif
                    </ul>
                </nav>
            @endif
        </div>

        @if ($unfinished === [])
            <div class="pg-tasks__empty">
                <span class="pg-tasks__empty-icon" aria-hidden="true"><x-polygon::icon name="tasks" /></span>
                <p class="pg-title-medium">{{ text('polygon::panel.tasks.none') }}</p>
                <p class="pg-panel__muted">{{ text('polygon::panel.tasks.empty_hint') }}</p>
            </div>
        @else
            @foreach ($groupOrder as $status)
                @continue(! $groups->has($status->value))
                <section class="pg-tasks__group" aria-labelledby="tasks-{{ $status->value }}-title" id="tasks-{{ $status->value }}" data-tone="{{ $tone($status) }}">
                    <h3 class="pg-tasks__group-title" id="tasks-{{ $status->value }}-title"><span class="pg-tasks__dot" aria-hidden="true"></span>{{ $status->label() }} <span class="pg-tasks__group-count">{{ $groups->get($status->value)->count() }}</span></h3>
                    <ul class="pg-tasks__list">
                        @foreach ($groups->get($status->value) as $task)
                            @include('polygon::panel.tasks.item', ['task' => $task, 'assignable' => $assignable, 'headingLevel' => 4])
                        @endforeach
                    </ul>
                </section>
            @endforeach
        @endif

        @if ($done !== [])
            <section class="pg-tasks__group pg-tasks__group--done" aria-labelledby="tasks-done-title" id="tasks-done" data-tone="success">
                <h2 class="pg-tasks__heading pg-title-large" id="tasks-done-title">{{ text('polygon::panel.tasks.recently_done') }}</h2>
                <ul class="pg-tasks__list">
                    @foreach ($done as $task)
                        @include('polygon::panel.tasks.item', ['task' => $task, 'assignable' => $assignable, 'headingLevel' => 3])
                    @endforeach
                </ul>
            </section>
        @endif
    </div>
@endsection
