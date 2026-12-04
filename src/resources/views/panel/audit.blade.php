{{-- Sekcja „Dziennik zdarzeń” (Http\Controllers\Panel\AuditController): filtry (strefa, kanał, typ, zakres dat) i tabela zdarzeń
kont od najnowszych z kontem, opisem, kanałem i adresem IP; stronicowanie. $filters: Queries\EventLog\AuditFilters, $entries:
LengthAwarePaginator<array{zone, account, channel, type, label, ip, at}>, $zones, $channels, $types. --}}
@extends('polygon::layouts.panel')

@section('title', text('polygon::panel.sections.audit.label'))

@section('content')
    <p class="pg-panel__lead pg-body-large">{{ text('polygon::panel.audit.lead') }}</p>
    <form class="pg-panel__filters" method="GET" role="search" aria-label="{{ text('polygon::panel.audit.filters') }}">
        <div class="pg-text-field pg-panel__filter-field">
            <select class="pg-text-field__input" id="audit-zone" name="zone">
                <option value="">{{ text('polygon::panel.audit.all') }}</option>
                @foreach ($zones as $zone)
                    <option value="{{ $zone->name }}" @selected($filters->zone === $zone->name)>{{ $zone->name }}</option>
                @endforeach
            </select>
            <label class="pg-text-field__label" for="audit-zone">{{ text('polygon::panel.audit.zone') }}</label>
        </div>
        <div class="pg-text-field pg-panel__filter-field">
            <select class="pg-text-field__input" id="audit-channel" name="channel">
                <option value="">{{ text('polygon::panel.audit.all') }}</option>
                @foreach ($channels as $channel)
                    <option value="{{ $channel->value }}" @selected($filters->channel === $channel)>{{ $channel->label() }}</option>
                @endforeach
            </select>
            <label class="pg-text-field__label" for="audit-channel">{{ text('polygon::panel.audit.channel') }}</label>
        </div>
        <div class="pg-text-field pg-panel__filter-field">
            <select class="pg-text-field__input" id="audit-type" name="type">
                <option value="">{{ text('polygon::panel.audit.all') }}</option>
                @foreach ($types as $type)
                    <option value="{{ $type }}" @selected($filters->type === $type)>{{ text('polygon::panel.audit.types.' . $type) === 'polygon::panel.audit.types.' . $type ? $type : text('polygon::panel.audit.types.' . $type) }}</option>
                @endforeach
            </select>
            <label class="pg-text-field__label" for="audit-type">{{ text('polygon::panel.audit.type') }}</label>
        </div>
        <div class="pg-text-field pg-panel__date-field">
            <input class="pg-text-field__input" id="audit-from" type="date" name="from" value="{{ $filters->from?->toDateString() }}" placeholder=" ">
            <label class="pg-text-field__label" for="audit-from">{{ text('polygon::panel.audit.from') }}</label>
        </div>
        <div class="pg-text-field pg-panel__date-field">
            <input class="pg-text-field__input" id="audit-to" type="date" name="to" value="{{ $filters->to?->toDateString() }}" placeholder=" ">
            <label class="pg-text-field__label" for="audit-to">{{ text('polygon::panel.audit.to') }}</label>
        </div>
        <button class="pg-button pg-button--tonal" type="submit">{{ text('polygon::panel.audit.apply') }}</button>
        <a class="pg-button pg-button--text" href="{{ route('polygon.audit.index') }}">{{ text('polygon::panel.audit.clear') }}</a>
    </form>
    <p class="pg-panel__count pg-body-medium" role="status">{{ text('polygon::panel.audit.count', ['count' => local_number($entries->total())]) }}</p>
    <div class="pg-table-wrap" tabindex="0" role="region" aria-label="{{ text('polygon::panel.sections.audit.label') }}">
        <table class="pg-table">
            <thead>
                <tr>
                    <th scope="col">{{ text('polygon::panel.audit.at') }}</th>
                    <th scope="col">{{ text('polygon::panel.audit.account') }}</th>
                    <th scope="col">{{ text('polygon::panel.audit.event') }}</th>
                    <th scope="col">{{ text('polygon::panel.audit.channel') }}</th>
                    <th scope="col">{{ text('polygon::panel.audit.ip') }}</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($entries as $entry)
                    <tr>
                        <td class="pg-panel__nowrap">{{ local_date($entry['at'], 'L LTS') }}</td>
                        <th scope="row"><span class="pg-panel__person"><span>{{ $entry['account'] }}</span><span class="pg-panel__muted">{{ $entry['zone'] }}</span></span></th>
                        <td>{{ $entry['label'] }}</td>
                        <td>@if ($entry['channel'] !== null)<span @class(['pg-badge', 'pg-badge--warning' => $entry['channel'] === \Simplysmart\Polygon\Enums\EventChannel::Security, 'pg-badge--info' => $entry['channel'] !== \Simplysmart\Polygon\Enums\EventChannel::Security])>{{ $entry['channel']->label() }}</span>@endif</td>
                        <td><code>{{ $entry['ip'] ?? '—' }}</code></td>
                    </tr>
                @empty
                    <tr><td colspan="5">{{ text('polygon::panel.audit.empty') }}</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @include('polygon::panel.pager', ['paginator' => $entries])
@endsection
