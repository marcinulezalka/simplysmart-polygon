{{-- Sekcja „Strefy i konta” (Http\Controllers\Panel\ZoneController::index): strefy z logowaniem z liczbą kont; z `accounts.view`
odnośnik do kont strefy. $zones: list<array{zone: Zones\ZoneDefinition, accounts: int}>, $canListAccounts. --}}
@extends('polygon::layouts.panel')

@section('title', text('polygon::panel.sections.zones.label'))

@section('content')
    <p class="pg-panel__lead pg-body-large">{{ text('polygon::panel.zones.lead') }}</p>
    <div class="pg-table-wrap" tabindex="0" role="region" aria-label="{{ text('polygon::panel.sections.zones.label') }}">
        <table class="pg-table">
            <thead>
                <tr>
                    <th scope="col">{{ text('polygon::panel.zones.zone') }}</th>
                    <th scope="col">{{ text('polygon::panel.zones.path') }}</th>
                    <th scope="col" class="pg-table__number">{{ text('polygon::panel.zones.accounts') }}</th>
                    @if ($canListAccounts)<th scope="col"><span class="pg-visually-hidden">{{ text('polygon::panel.zones.actions') }}</span></th>@endif
                </tr>
            </thead>
            <tbody>
                @foreach ($zones as $row)
                    <tr>
                        <th scope="row">{{ $row['zone']->name }}</th>
                        <td><code>/{{ $row['zone']->slug }}</code></td>
                        <td class="pg-table__number">{{ local_number($row['accounts']) }}</td>
                        @if ($canListAccounts)
                            <td class="pg-panel__actions-cell">
                                <a class="pg-button pg-button--text" href="{{ route('polygon.zones.accounts', ['managedZone' => $row['zone']->name]) }}">{{ text('polygon::panel.zones.open_accounts') }}<span class="pg-visually-hidden">: {{ $row['zone']->name }}</span><x-polygon::icon name="chevron-right" /></a>
                            </td>
                        @endif
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
@endsection
