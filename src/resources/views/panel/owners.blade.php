{{-- Sekcja „Właściciele stref” (Http\Controllers\Panel\OwnerController): założenie właściciela (`owners.assign`) — strefa
z rejestru Permissions\ZoneOwnerProvisioners, organizacja (aktywna; pusta — rola globalna), imię i nazwisko, adres e-mail
— i właściciele każdej z tych stref z organizacją i stanem konta. $zones: list<array{zone: Zones\ZoneDefinition, owners:
list<array{account, organization: ?string}>}>, $organizations: list<array{organization, depth}>, $selectedZone,
$selectedOrganization, $canAssign. --}}
@extends('polygon::layouts.panel')

@section('title', text('polygon::panel.sections.owners.label'))

@section('content')
    <p class="pg-panel__lead pg-body-large">{{ text('polygon::panel.owners.lead') }}</p>

    @if ($zones === [])
        <div class="pg-alert pg-alert--info" role="status"><x-polygon::icon name="alert" /><p>{{ text('polygon::panel.owners.no_zones') }}</p></div>
    @else
        @if ($canAssign)
            <form class="pg-panel__section pg-card pg-card--outlined" method="POST" action="{{ route('polygon.owners.store') }}">
                @csrf
                <h2 class="pg-card__title">{{ text('polygon::panel.owners.create') }}</h2>
                <p class="pg-card__text">{{ text('polygon::panel.owners.create_lead') }}</p>
                <div class="pg-panel__fields pg-panel__fields--row">
                    <div @class(['pg-text-field', 'pg-text-field--invalid' => $errors->has('zone')])>
                        <select class="pg-text-field__input" id="owner-zone" name="zone" required>
                            @foreach ($zones as ['zone' => $zone])
                                <option value="{{ $zone->name }}" @selected(old('zone', $selectedZone) === $zone->name)>{{ $zone->name }}{{ $zone->roleContexts ? ' — ' . text('polygon::panel.owners.in_organizations') : '' }}</option>
                            @endforeach
                        </select>
                        <label class="pg-text-field__label" for="owner-zone">{{ text('polygon::panel.owners.zone') }}</label>
                    </div>
                    <div @class(['pg-text-field', 'pg-text-field--invalid' => $errors->has('organization')])>
                        <select class="pg-text-field__input" id="owner-organization" name="organization" aria-describedby="owner-organization-hint">
                            <option value="">{{ text('polygon::panel.owners.no_organization') }}</option>
                            @foreach ($organizations as ['organization' => $organization, 'depth' => $depth])
                                <option value="{{ $organization->token }}" @selected(old('organization', $selectedOrganization) === $organization->token)>{{ str_repeat('  ', $depth) }}{{ $depth > 0 ? '└ ' : '' }}{{ $organization->name }}</option>
                            @endforeach
                        </select>
                        <label class="pg-text-field__label" for="owner-organization">{{ text('polygon::panel.owners.organization') }}</label>
                        <p class="pg-text-field__supporting" id="owner-organization-hint">{{ text('polygon::panel.owners.organization_hint') }}</p>
                    </div>
                    <div @class(['pg-text-field', 'pg-text-field--invalid' => $errors->has('name')])>
                        <input class="pg-text-field__input" id="owner-name" name="name" value="{{ old('name') }}" required maxlength="255" autocomplete="off" placeholder=" ">
                        <label class="pg-text-field__label" for="owner-name">{{ text('polygon::panel.owners.name') }}</label>
                    </div>
                    <div @class(['pg-text-field', 'pg-text-field--invalid' => $errors->has('email')])>
                        <input class="pg-text-field__input" id="owner-email" type="email" name="email" value="{{ old('email') }}" required maxlength="255" autocomplete="off" placeholder=" ">
                        <label class="pg-text-field__label" for="owner-email">{{ text('polygon::panel.owners.email') }}</label>
                    </div>
                </div>
                <div class="pg-card__footer"><button class="pg-button" type="submit"><x-polygon::icon name="add" />{{ text('polygon::panel.owners.create_action') }}</button></div>
            </form>
        @endif

        @foreach ($zones as ['zone' => $zone, 'owners' => $owners])
            <section class="pg-panel__section" aria-labelledby="owners-{{ $zone->name }}">
                <h2 class="pg-title-large" id="owners-{{ $zone->name }}">{{ text('polygon::panel.owners.zone_owners', ['zone' => $zone->name, 'count' => local_number(count($owners))]) }}</h2>
                <div class="pg-table-wrap" tabindex="0" role="region" aria-labelledby="owners-{{ $zone->name }}">
                    <table class="pg-table">
                        <thead>
                            <tr>
                                <th scope="col">{{ text('polygon::panel.zones.account') }}</th>
                                <th scope="col">{{ text('polygon::panel.owners.organization') }}</th>
                                <th scope="col">{{ text('polygon::panel.zones.state_label') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($owners as ['account' => $account, 'organization' => $organization])
                                <tr>
                                    <th scope="row"><span class="pg-panel__person"><span>{{ $account->displayName() }}</span><span class="pg-panel__muted">{{ $account->emailAddress() }}</span></span></th>
                                    <td>{{ $organization ?? text('polygon::panel.owners.global') }}</td>
                                    <td>@include('polygon::panel.account-state', ['account' => $account])</td>
                                </tr>
                            @empty
                                <tr><td colspan="3">{{ text('polygon::panel.owners.empty') }}</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </section>
        @endforeach
    @endif
@endsection
