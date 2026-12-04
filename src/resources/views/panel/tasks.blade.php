{{-- Sekcja „Zadania” (Http\Controllers\Panel\TaskController): osobista lista TODO konta — dodanie, karty niewykonanych
zadań (stan, termin, opis, commity, rozpoczęcie, przekazanie do sprawdzenia z linkami do commitów, wykonanie, zmiana treści
i usunięcie w rozwijanych formularzach) i ostatnio wykonane z cofnięciem. $unfinished, $done: list<Models\AccountTask>,
$maxCommits. --}}
@extends('polygon::layouts.panel')

@section('title', text('polygon::panel.sections.tasks.label'))

@section('content')
    <p class="pg-panel__lead pg-body-large">{{ text('polygon::panel.tasks.lead') }}</p>

    <form class="pg-panel__filters" method="POST" action="{{ route('polygon.tasks.store') }}">
        @csrf
        <div @class(['pg-text-field', 'pg-text-field--invalid' => $errors->has('name') && ! old('_task')])>
            <input class="pg-text-field__input" id="task-new" name="name" value="{{ old('_task') ? '' : old('name') }}" required maxlength="255" autocomplete="off" placeholder=" ">
            <label class="pg-text-field__label" for="task-new">{{ text('polygon::panel.tasks.new') }}</label>
        </div>
        <button class="pg-button" type="submit"><x-polygon::icon name="add" />{{ text('polygon::panel.tasks.add') }}</button>
    </form>

    <h2 class="pg-panel__heading">{{ text('polygon::panel.tasks.unfinished', ['count' => count($unfinished)]) }}</h2>
    @if ($unfinished === [])
        <p class="pg-panel__muted">{{ text('polygon::panel.tasks.none') }}</p>
    @else
        <ul class="pg-panel__entries">
            @foreach ($unfinished as $task)
                @include('polygon::panel.tasks.item', ['task' => $task])
            @endforeach
        </ul>
    @endif

    @if ($done !== [])
        <h2 class="pg-panel__heading">{{ text('polygon::panel.tasks.recently_done') }}</h2>
        <ul class="pg-panel__entries">
            @foreach ($done as $task)
                @include('polygon::panel.tasks.item', ['task' => $task])
            @endforeach
        </ul>
    @endif
@endsection
