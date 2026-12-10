{{-- Sprawa sygnalisty pod kodem (ReportController::lookup/show/reply): bez sprawy — pole kodu; ze sprawą — numer, stan,
terminy, informacja zwrotna, wiadomości i odpowiedź (kod idzie dalej w ukrytym polu POST). $report
(?Models\WhistleblowerReport z `messages`), $code, $sent (opcjonalnie). --}}
@extends('polygon::whistleblowing.layout')

@section('title', text('polygon::whistleblowing.case.title'))

@section('content')
    @if ($report === null)
        <form class="pg-panel__fields" method="POST" action="{{ route('polygon.whistleblowing.case.show') }}">
            @csrf
            <div class="pg-text-field">
                <input class="pg-text-field__input" id="wb-code" name="code" required maxlength="40" autocomplete="off" placeholder=" ">
                <label class="pg-text-field__label" for="wb-code">{{ text('polygon::whistleblowing.case.code') }}</label>
            </div>
            <p><button class="pg-button" type="submit"><x-polygon::icon name="search" />{{ text('polygon::whistleblowing.case.open') }}</button></p>
        </form>
    @else
        <div class="pg-legal__intro pg-body-large">
            <p>{{ text('polygon::whistleblowing.case.summary', ['number' => $report->name, 'status' => $report->status->label(), 'date' => local_date($report->received_at)]) }}</p>
            <p>{{ text('polygon::whistleblowing.case.deadlines', ['acknowledge' => local_date($report->acknowledge_due_at), 'feedback' => local_date($report->feedback_due_at)]) }}</p>
            @if (isset($sent))
                <p role="status">{{ text('polygon::whistleblowing.case.sent') }}</p>
            @endif
        </div>
        @if ($report->feedback !== null)
            <section class="pg-card pg-card--outlined">
                <h2 class="pg-card__title">{{ text('polygon::whistleblowing.case.feedback') }}</h2>
                <p>{!! nl2br(e($report->feedback)) !!}</p>
            </section>
        @endif
        <section>
            <h2 class="pg-title-large">{{ text('polygon::whistleblowing.case.messages') }}</h2>
            @forelse ($report->messages->sortBy('id') as $message)
                <article class="pg-card {{ $message->from_reporter ? 'pg-card--outlined' : 'pg-card--filled' }}">
                    <p class="pg-body-small">{{ $message->from_reporter ? text('polygon::whistleblowing.case.you') : text('polygon::whistleblowing.case.handler') }} · {{ $message->created_at === null ? '' : local_date($message->created_at, 'L LT') }}</p>
                    <p>{!! nl2br(e($message->body)) !!}</p>
                </article>
            @empty
                <p class="pg-body-medium">{{ text('polygon::whistleblowing.case.no_messages') }}</p>
            @endforelse
        </section>
        @if ($report->status !== \Simplysmart\Polygon\Enums\WhistleblowingStatus::Closed)
            <form class="pg-panel__fields" method="POST" action="{{ route('polygon.whistleblowing.case.reply') }}">
                @csrf
                <input type="hidden" name="code" value="{{ $code }}">
                <div class="pg-text-field">
                    <textarea class="pg-text-field__input" id="wb-body" name="body" rows="5" required maxlength="{{ \Simplysmart\Polygon\Models\WhistleblowerMessage::BODY_MAX_LENGTH }}" placeholder=" "></textarea>
                    <label class="pg-text-field__label" for="wb-body">{{ text('polygon::whistleblowing.case.reply') }}</label>
                </div>
                <p><button class="pg-button" type="submit"><x-polygon::icon name="publish" />{{ text('polygon::whistleblowing.case.send') }}</button></p>
            </form>
        @endif
    @endif
@endsection
