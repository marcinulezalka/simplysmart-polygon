{{-- Pulpit panelu zarządzania (Http\Controllers\Panel\DashboardController): lista konfiguracji systemu z postępem
(Panel\Setup\SetupChecklist; po zrobieniu wszystkich zadań zwinięta) i karta każdej sekcji, którą konto może otworzyć.
$setup: list<array{step: SetupStep, url: string, done: bool}>, $cards. --}}
@extends('polygon::layouts.panel')

@section('title', text('polygon::panel.sections.dashboard.label'))

@section('content')
    <p class="pg-panel__lead pg-body-large">{{ text('polygon::panel.dashboard_intro') }}</p>

    @if ($setup !== [])
        @php($doneCount = count(array_filter($setup, static fn(array $item): bool => $item['done'])))
        @php($complete = $doneCount === count($setup))
        <details class="pg-panel__section pg-card pg-card--outlined pg-panel__setup" @if (! $complete) open @endif>
            <summary class="pg-panel__setup-summary">
                <span class="pg-card__title">{{ text('polygon::panel.setup.title') }}</span>
                <span class="pg-panel__muted">{{ text($complete ? 'polygon::panel.setup.complete' : 'polygon::panel.setup.progress', ['done' => $doneCount, 'total' => count($setup)]) }}</span>
                <progress class="pg-progress" max="{{ count($setup) }}" value="{{ $doneCount }}" aria-label="{{ text('polygon::panel.setup.progress', ['done' => $doneCount, 'total' => count($setup)]) }}"></progress>
            </summary>
            <ol class="pg-panel__setup-list">
                @foreach ($setup as ['step' => $step, 'url' => $url, 'done' => $done])
                    <li @class(['pg-panel__setup-step', 'is-done' => $done])>
                        <span class="pg-panel__setup-mark" aria-hidden="true">@if ($done)<x-polygon::icon name="check" />@else{{ $loop->iteration }}@endif</span>
                        <span class="pg-panel__setup-text">
                            <a href="{{ $url }}">{{ $step->title() }}</a>
                            <span class="pg-panel__muted">{{ $step->lead() }}</span>
                        </span>
                        <span @class(['pg-badge', 'pg-badge--success' => $done])>{{ text($done ? 'polygon::panel.setup.done' : 'polygon::panel.setup.todo') }}</span>
                    </li>
                @endforeach
            </ol>
        </details>
    @endif

    <ul class="pg-panel__cards">
        @foreach ($cards as $card)
            <li>
                <a class="pg-panel__card pg-card pg-card--outlined" href="{{ $card->url }}">
                    <span class="pg-panel__card-icon"><x-polygon::icon :name="$card->item->icon" /></span>
                    <span class="pg-card__title">{{ $card->item->label }}</span>
                    <span class="pg-card__text">{{ $card->item->description }}</span>
                </a>
            </li>
        @endforeach
    </ul>
@endsection
