{{-- Sekcja „Zgłoszenia sygnalistów” (Http\Controllers\Panel\WhistleblowingController::index): rejestr zgłoszeń
wewnętrznych bieżącej organizacji — numer, data, dziedzina, stan i terminy (przekroczone wyróżnione). $reports
(LengthAwarePaginator<Models\WhistleblowerReport>). --}}
@extends('polygon::layouts.panel')

@section('title', text('polygon::panel.sections.whistleblowing.label'))

@section('content')
    <p class="pg-panel__lead pg-body-large">{{ text('polygon::panel.whistleblowing.lead') }}</p>
    @if ($reports->isEmpty())
        <p class="pg-panel__muted">{{ text('polygon::panel.whistleblowing.empty') }}</p>
    @else
        <div class="pg-table-wrap" tabindex="0" role="region" aria-label="{{ text('polygon::panel.sections.whistleblowing.label') }}">
            <table class="pg-table">
                <thead>
                    <tr>
                        <th scope="col">{{ text_data('polygon::' . \Simplysmart\Polygon\Models\WhistleblowerReport::class, 'name') }}</th>
                        <th scope="col">{{ text_data('polygon::' . \Simplysmart\Polygon\Models\WhistleblowerReport::class, 'received_at') }}</th>
                        <th scope="col">{{ text_data('polygon::' . \Simplysmart\Polygon\Models\WhistleblowerReport::class, 'category') }}</th>
                        <th scope="col">{{ text_data('polygon::' . \Simplysmart\Polygon\Models\WhistleblowerReport::class, 'status') }}</th>
                        <th scope="col">{{ text('polygon::panel.whistleblowing.deadline') }}</th>
                        <th scope="col"><span class="pg-visually-hidden">{{ text('polygon::panel.whistleblowing.open') }}</span></th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($reports as $report)
                        @php($due = $report->acknowledged_at === null ? $report->acknowledge_due_at : ($report->closed_at === null ? $report->feedback_due_at : null))
                        <tr>
                            <th scope="row"><code>{{ $report->name }}</code></th>
                            <td>{{ local_date($report->received_at) }}</td>
                            <td>{{ $report->category->label() }}</td>
                            <td><span class="pg-badge">{{ $report->status->label() }}</span></td>
                            <td>@if ($due !== null)<span @class(['pg-badge', 'pg-badge--danger' => $due->isPast()])>{{ local_date($due) }}</span>@endif</td>
                            <td class="pg-panel__actions-cell"><a class="pg-button pg-button--text" href="{{ route('polygon.whistleblowing.show', ['report' => $report->token]) }}">{{ text('polygon::panel.whistleblowing.open') }}<span class="pg-visually-hidden">: {{ $report->name }}</span><x-polygon::icon name="chevron-right" /></a></td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
@endsection
