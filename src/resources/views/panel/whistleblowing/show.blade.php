{{-- Karta zgłoszenia sygnalisty (Http\Controllers\Panel\WhistleblowingController::show): numer, stan, terminy, dziedzina,
treść, osoba, której dotyczy, dane sygnalisty (albo „anonimowe”), działania następcze, informacja zwrotna, wiadomości
oraz działania: potwierdzenie, wiadomość do sygnalisty, opis działań następczych, zamknięcie z informacją zwrotną.
$report (Models\WhistleblowerReport z `messages`). --}}
@extends('polygon::layouts.panel')

@php($label = fn (string $field) => text_data('polygon::' . \Simplysmart\Polygon\Models\WhistleblowerReport::class, $field))
@php($closed = $report->status === \Simplysmart\Polygon\Enums\WhistleblowingStatus::Closed)

@section('title', $report->name)

@section('content')
    <p><a class="pg-button pg-button--text" href="{{ route('polygon.whistleblowing.index') }}">{{ text('polygon::panel.whistleblowing.back') }}</a></p>
    <p class="pg-panel__lead pg-body-large"><span class="pg-badge pg-badge--info">{{ $report->status->label() }}</span> {{ local_date($report->received_at, 'L LT') }} · {{ $report->category->label() }}</p>
    <p class="pg-panel__muted">{{ text('polygon::panel.whistleblowing.deadlines', ['acknowledge' => local_date($report->acknowledge_due_at), 'feedback' => local_date($report->feedback_due_at)]) }}@if ($report->retain_until !== null) · {{ $label('retain_until') }}: {{ local_date($report->retain_until) }}@endif</p>

    <section class="pg-panel__section pg-card pg-card--outlined">
        <h2 class="pg-card__title">{{ $label('description') }}</h2>
        <p>{!! nl2br(e($report->description)) !!}</p>
        @if ($report->concerned_person !== null)<p><strong>{{ $label('concerned_person') }}:</strong> {{ $report->concerned_person }}</p>@endif
        <p><strong>{{ text('polygon::panel.whistleblowing.reporter') }}:</strong> {{ $report->anonymous() ? text('polygon::panel.whistleblowing.anonymous') : trim(($report->reporter_name ?? '') . ' ' . ($report->reporter_contact ?? '')) }}</p>
        @if ($report->follow_up !== null)<p><strong>{{ $label('follow_up') }}:</strong> {!! nl2br(e($report->follow_up)) !!}</p>@endif
        @if ($report->feedback !== null)<p><strong>{{ $label('feedback') }}:</strong> {!! nl2br(e($report->feedback)) !!}</p>@endif
    </section>

    <h2 class="pg-panel__heading">{{ text('polygon::panel.whistleblowing.messages') }}</h2>
    @forelse ($report->messages->sortBy('id') as $message)
        <article class="pg-card {{ $message->from_reporter ? 'pg-card--outlined' : 'pg-card--filled' }}">
            <p class="pg-body-small">{{ $message->from_reporter ? text('polygon::panel.whistleblowing.reporter') : text('polygon::panel.whistleblowing.handler') }} · {{ $message->created_at === null ? '' : local_date($message->created_at, 'L LT') }}</p>
            <p>{!! nl2br(e($message->body)) !!}</p>
        </article>
    @empty
        <p class="pg-panel__muted">{{ text('polygon::panel.whistleblowing.no_messages') }}</p>
    @endforelse

    @unless ($closed)
        @if ($report->acknowledged_at === null)
            <form method="POST" action="{{ route('polygon.whistleblowing.update', ['report' => $report->token]) }}">
                @csrf
                @method('PUT')
                <input type="hidden" name="action" value="acknowledge">
                <p><button class="pg-button pg-button--tonal" type="submit"><x-polygon::icon name="check" />{{ text('polygon::panel.whistleblowing.actions.acknowledge') }}</button></p>
            </form>
        @endif
        @foreach (['message', 'follow_up', 'close'] as $action)
            <form class="pg-panel__section pg-card pg-card--outlined pg-panel__fields" method="POST" action="{{ route('polygon.whistleblowing.update', ['report' => $report->token]) }}">
                @csrf
                @method('PUT')
                <input type="hidden" name="action" value="{{ $action }}">
                <div class="pg-text-field">
                    <textarea class="pg-text-field__input" id="wb-{{ $action }}" name="text" rows="4" required placeholder=" ">{{ $action === 'follow_up' ? $report->follow_up : '' }}</textarea>
                    <label class="pg-text-field__label" for="wb-{{ $action }}">{{ text('polygon::panel.whistleblowing.fields.' . $action) }}</label>
                </div>
                <p><button @class(['pg-button', 'pg-button--tonal' => $action !== 'close']) type="submit">{{ text('polygon::panel.whistleblowing.actions.' . $action) }}</button></p>
            </form>
        @endforeach
    @endunless
@endsection
