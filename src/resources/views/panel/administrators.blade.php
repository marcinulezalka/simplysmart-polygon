{{-- Sekcja „Administratorzy” (Http\Controllers\Panel\AdministratorController): nowe konto z rolą (`users.manage`), wyszukiwanie
i tabela kont strefy `polygon` (nazwa z adresem, stan, role) z odebraniem roli i nadaniem nowej (`roles.manage`). Formularze
podają tylko role, które zalogowany może nadać (bez eskalacji); własnego konta nie zmienia. $zone, $admin, $accounts:
LengthAwarePaginator<Models\ZoneAccount>, $accountRoles: array<token, list<string>>, $assignable: list<string>, $search,
$canAssign, $canCreate. --}}
@extends('polygon::layouts.panel')

@section('title', text('polygon::panel.sections.administrators.label'))

@section('content')
    <p class="pg-panel__lead pg-body-large">{{ text('polygon::panel.administrators.lead') }}</p>

    @if ($canCreate && $assignable !== [])
        <form class="pg-panel__section pg-card pg-card--outlined" method="POST" action="{{ route('polygon.administrators.store') }}">
            @csrf
            <h2 class="pg-card__title">{{ text('polygon::panel.administrators.create') }}</h2>
            <p class="pg-card__text">{{ text('polygon::panel.administrators.create_lead') }}</p>
            <div class="pg-panel__fields pg-panel__fields--row">
                <div class="pg-text-field">
                    <input class="pg-text-field__input" id="admin-name" name="name" value="{{ old('name') }}" required maxlength="255" autocomplete="off" placeholder=" ">
                    <label class="pg-text-field__label" for="admin-name">{{ text('polygon::panel.administrators.name') }}</label>
                </div>
                <div class="pg-text-field">
                    <input class="pg-text-field__input" id="admin-email" type="email" name="email" value="{{ old('email') }}" required maxlength="255" autocomplete="off" placeholder=" ">
                    <label class="pg-text-field__label" for="admin-email">{{ text('polygon::panel.administrators.email') }}</label>
                </div>
                <div class="pg-text-field">
                    <select class="pg-text-field__input" id="admin-role" name="role" required>
                        @foreach ($assignable as $role)
                            <option value="{{ $role }}" @selected(old('role') === $role)>{{ $zone->roleLabel($role) }}</option>
                        @endforeach
                    </select>
                    <label class="pg-text-field__label" for="admin-role">{{ text('polygon::panel.administrators.role') }}</label>
                </div>
            </div>
            <div class="pg-card__footer"><button class="pg-button" type="submit"><x-polygon::icon name="people" />{{ text('polygon::panel.administrators.create_action') }}</button></div>
        </form>
    @endif

    <form class="pg-panel__filters" method="GET" role="search">
        <div class="pg-text-field">
            <input class="pg-text-field__input" id="admin-search" type="search" name="q" value="{{ $search }}" placeholder=" ">
            <label class="pg-text-field__label" for="admin-search">{{ text('polygon::panel.zones.search') }}</label>
        </div>
        <button class="pg-button pg-button--tonal" type="submit">{{ text('polygon::panel.zones.search_action') }}</button>
    </form>
    <p class="pg-panel__count pg-body-medium" role="status">{{ text('polygon::panel.zones.count', ['count' => local_number($accounts->total())]) }}</p>
    <div class="pg-table-wrap" tabindex="0" role="region" aria-label="{{ text('polygon::panel.sections.administrators.label') }}">
        <table class="pg-table">
            <thead>
                <tr>
                    <th scope="col">{{ text('polygon::panel.zones.account') }}</th>
                    <th scope="col">{{ text('polygon::panel.zones.state_label') }}</th>
                    <th scope="col">{{ text('polygon::panel.administrators.roles') }}</th>
                    @if ($canAssign)<th scope="col">{{ text('polygon::panel.administrators.assign') }}</th>@endif
                </tr>
            </thead>
            <tbody>
                @forelse ($accounts as $account)
                    @php($self = $account->is($admin))
                    @php($held = $accountRoles[$account->token] ?? [])
                    <tr>
                        <th scope="row"><span class="pg-panel__person"><span>{{ $account->displayName() }}@if ($self) <span class="pg-badge">{{ text('polygon::panel.administrators.you') }}</span>@endif</span><span class="pg-panel__muted">{{ $account->emailAddress() }}</span></span></th>
                        <td>@include('polygon::panel.account-state', ['account' => $account])</td>
                        <td>
                            <ul class="pg-panel__chips" aria-label="{{ text('polygon::panel.administrators.roles_of', ['name' => $account->displayName()]) }}">
                                @forelse ($held as $role)
                                    <li class="pg-chip">
                                        {{ $zone->roleLabel($role) }}
                                        @if ($canAssign && ! $self && in_array($role, $assignable, true))
                                            <form method="POST" action="{{ route('polygon.administrators.roles.revoke', ['account' => $account->token, 'role' => $role]) }}">
                                                @csrf
                                                @method('DELETE')
                                                <button class="pg-panel__chip-remove" type="submit" aria-label="{{ text('polygon::panel.administrators.revoke', ['role' => $zone->roleLabel($role), 'name' => $account->displayName()]) }}" title="{{ text('polygon::panel.administrators.revoke', ['role' => $zone->roleLabel($role), 'name' => $account->displayName()]) }}"><x-polygon::icon name="close" /></button>
                                            </form>
                                        @endif
                                    </li>
                                @empty
                                    <li class="pg-panel__muted">{{ text('polygon::panel.administrators.no_roles') }}</li>
                                @endforelse
                            </ul>
                        </td>
                        @if ($canAssign)
                            <td>
                                @php($missing = array_values(array_diff($assignable, $held)))
                                @if (! $self && $missing !== [])
                                    <form class="pg-panel__inline-form" method="POST" action="{{ route('polygon.administrators.roles.assign', ['account' => $account->token]) }}">
                                        @csrf
                                        <label class="pg-visually-hidden" for="role-{{ $account->token }}">{{ text('polygon::panel.administrators.assign_to', ['name' => $account->displayName()]) }}</label>
                                        <select class="pg-panel__date" id="role-{{ $account->token }}" name="role" required>
                                            @foreach ($missing as $role)
                                                <option value="{{ $role }}">{{ $zone->roleLabel($role) }}</option>
                                            @endforeach
                                        </select>
                                        <button class="pg-button pg-button--text" type="submit">{{ text('polygon::panel.administrators.assign_action') }}<span class="pg-visually-hidden">: {{ $account->displayName() }}</span></button>
                                    </form>
                                @else
                                    <span class="pg-panel__muted">—</span>
                                @endif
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
