{{-- Konta strefy (Http\Controllers\Panel\ZoneController::accounts): wyszukiwanie po nazwie albo dokładnym adresie e-mail, tabela
kont (nazwa z adresem, stan, ostatnie logowanie) z akcjami (`accounts.manage`) i stronicowanie. $managedZone: Zones\ZoneDefinition,
$accounts: LengthAwarePaginator<Models\ZoneAccount>, $search, $actions: list<Panel\AccountAction> (puste bez uprawnienia). --}}
@extends('polygon::layouts.panel')

@section('title', text('polygon::panel.zones.accounts_title', ['zone' => $managedZone->name]))

@section('content')
    <p class="pg-panel__lead"><a class="pg-button pg-button--text" href="{{ route('polygon.zones.index') }}">{{ text('polygon::panel.zones.back') }}</a></p>
    <form class="pg-panel__filters" method="GET" role="search">
        <div class="pg-text-field">
            <input class="pg-text-field__input" id="account-search" type="search" name="q" value="{{ $search }}" placeholder=" " aria-describedby="account-search-hint">
            <label class="pg-text-field__label" for="account-search">{{ text('polygon::panel.zones.search') }}</label>
            <p class="pg-text-field__supporting" id="account-search-hint">{{ text('polygon::panel.zones.search_hint') }}</p>
        </div>
        <button class="pg-button pg-button--tonal" type="submit">{{ text('polygon::panel.zones.search_action') }}</button>
    </form>
    <p class="pg-panel__count pg-body-medium" role="status">{{ text('polygon::panel.zones.count', ['count' => local_number($accounts->total())]) }}</p>
    <div class="pg-table-wrap" tabindex="0" role="region" aria-label="{{ text('polygon::panel.zones.accounts_title', ['zone' => $managedZone->name]) }}">
        <table class="pg-table">
            <thead>
                <tr>
                    <th scope="col">{{ text('polygon::panel.zones.account') }}</th>
                    <th scope="col">{{ text('polygon::panel.zones.state_label') }}</th>
                    <th scope="col">{{ text('polygon::panel.zones.last_login') }}</th>
                    @if ($actions !== [])<th scope="col"><span class="pg-visually-hidden">{{ text('polygon::panel.zones.actions') }}</span></th>@endif
                </tr>
            </thead>
            <tbody>
                @forelse ($accounts as $managedAccount)
                    <tr>
                        <th scope="row"><span class="pg-panel__person"><span>{{ $managedAccount->displayName() }}</span><span class="pg-panel__muted">{{ $managedAccount->emailAddress() }}</span></span></th>
                        <td>@include('polygon::panel.account-state', ['account' => $managedAccount])</td>
                        <td>{{ $managedAccount->getAttribute('last_login_at') === null ? '—' : local_date($managedAccount->getAttribute('last_login_at'), 'L LT') }}</td>
                        @if ($actions !== [])
                            <td class="pg-panel__actions-cell">
                                @foreach ($actions as $action)
                                    @continue(! $action->appliesTo($managedAccount))
                                    <form method="POST" action="{{ route('polygon.zones.accounts.action', ['managedZone' => $managedZone->name, 'account' => $managedAccount->token, 'action' => $action->value]) }}">
                                        @csrf
                                        <button @class(['pg-button', 'pg-button--text', 'pg-panel__danger' => $action === \Simplysmart\Polygon\Panel\AccountAction::Deactivate]) type="submit">{{ $action->label() }}<span class="pg-visually-hidden">: {{ $managedAccount->displayName() }}</span></button>
                                    </form>
                                @endforeach
                            </td>
                        @endif
                    </tr>
                @empty
                    <tr><td colspan="4">{{ text('polygon::panel.zones.empty') }}</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @include('polygon::panel.pager', ['paginator' => $accounts])
@endsection
