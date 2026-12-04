{{-- Karta organizacji (Http\Controllers\Panel\OrganizationController::create, show): dane podstawowe z miejscem w drzewie,
identyfikatory, kontakt i adres w grupach pól; bez `organizations.manage` pola są tylko do odczytu. Przy istniejącej
organizacji także wyłączenie albo włączenie i lista członków ze wszystkich stref z rolami w organizacji, z dołączaniem
istniejącego konta i odłączaniem (Http\Controllers\Panel\OrganizationMemberController; poza organizacją operatora). $organization: ?Models\Organization,
$parent: ?Models\Organization, $parents: list<array{organization, depth}>, $countries, $memberZones: list<ZoneDefinition>, $unitTypes: Collection<OrganizationUnitType> (włączone), $members: list<array{zone, account, roles,
since}>, $canManage, logo organizacji (Organizations\OrganizationLogo, Http\Controllers\Panel\OrganizationLogoController):
pola dodatkowe ($customAttributes: list<Attributes\CustomAttribute>, <x-polygon::attributes-editor>), $logoVersion (null — brak własnego), $inheritedLogo (organizacja nadrzędna, której logo idzie w mailach, albo null). --}}
@extends('polygon::layouts.panel')

@php($title = $organization?->name ?? text('polygon::panel.organizations.create'))
@php($value = static fn (string $field): string => (string) old($field, $organization?->getAttribute($field === 'parent' ? 'token' : $field) ?? ''))
@php($groups = [
    'basic' => ['name' => ['maxlength' => 255, 'required' => true, 'autocomplete' => 'organization'], 'short_name' => ['maxlength' => 100]],
    'identifiers' => ['nip' => ['maxlength' => 20, 'inputmode' => 'numeric'], 'regon' => ['maxlength' => 14, 'inputmode' => 'numeric'], 'krs' => ['maxlength' => 10, 'inputmode' => 'numeric']],
    'contact' => ['email' => ['type' => 'email', 'maxlength' => 255, 'autocomplete' => 'email'], 'billing_email' => ['type' => 'email', 'maxlength' => 255], 'phone' => ['type' => 'tel', 'maxlength' => 32, 'autocomplete' => 'tel'], 'mobile_phone' => ['type' => 'tel', 'maxlength' => 32]],
    'address' => ['street' => ['maxlength' => 255, 'autocomplete' => 'address-line1'], 'postal_code' => ['maxlength' => 10, 'autocomplete' => 'postal-code', 'hint' => true], 'city' => ['maxlength' => 100, 'autocomplete' => 'address-level2']],
])

@section('title', $title)

@section('content')
    <p class="pg-panel__lead"><a class="pg-button pg-button--text" href="{{ route('polygon.organizations.index') }}">{{ text('polygon::panel.organizations.back') }}</a></p>

    @if ($organization !== null)
        <div class="pg-panel__intro">
            <p class="pg-body-large pg-panel__lead">
                @if ($organization->is_active)
                    <span class="pg-badge pg-badge--success">{{ text('polygon::panel.organizations.state.active') }}</span>
                @else
                    <span class="pg-badge pg-badge--danger">{{ text('polygon::panel.organizations.state.inactive') }}</span>
                @endif
                @if ($organization->isHero())<span class="pg-badge pg-badge--info">{{ text('polygon::panel.organizations.hero') }}</span>@endif
                @if ($organization->isDepartment())<span class="pg-badge">{{ text('polygon::panel.organizations.department') }}</span>@endif
            </p>
            @if ($canManage && ! $organization->isHero())
                <form method="POST" action="{{ route('polygon.organizations.active', ['organization' => $organization->token]) }}">
                    @csrf
                    <input type="hidden" name="active" value="{{ $organization->is_active ? 0 : 1 }}">
                    <button class="pg-button pg-button--outlined" type="submit"><x-polygon::icon :name="$organization->is_active ? 'block' : 'check'" />{{ text($organization->is_active ? 'polygon::panel.organizations.disable' : 'polygon::panel.organizations.enable') }}</button>
                </form>
            @endif
        </div>
    @endif

    <form class="pg-panel__organization" method="POST" action="{{ $organization ? route('polygon.organizations.update', ['organization' => $organization->token]) : route('polygon.organizations.store') }}" novalidate>
        @csrf
        @if ($organization)@method('PUT')@endif
        <fieldset class="pg-panel__groups" @disabled(! $canManage)>
            @foreach ($groups as $group => $fields)
                <fieldset class="pg-card pg-card--outlined pg-panel__group">
                    <legend class="pg-card__title">{{ text('polygon::panel.organizations.groups.' . $group) }}</legend>
                    <div class="pg-panel__fields pg-panel__fields--row">
                        @foreach ($fields as $field => $options)
                            @php($error = $errors->first($field))
                            @php($described = trim(($error ? "org-{$field}-error " : '') . (($options['hint'] ?? false) ? "org-{$field}-hint" : '')))
                            <div @class(['pg-text-field', 'pg-text-field--invalid' => $error])>
                                <input class="pg-text-field__input" id="org-{{ $field }}" name="{{ $field }}" type="{{ $options['type'] ?? 'text' }}" value="{{ $value($field) }}" maxlength="{{ $options['maxlength'] }}" placeholder=" "
                                    @if (isset($options['inputmode'])) inputmode="{{ $options['inputmode'] }}" @endif
                                    autocomplete="{{ $options['autocomplete'] ?? 'off' }}" @required($options['required'] ?? false)
                                    @if ($error) aria-invalid="true" @endif @if ($described !== '') aria-describedby="{{ $described }}" @endif>
                                <label class="pg-text-field__label" for="org-{{ $field }}">{{ text('polygon::panel.organizations.fields.' . $field) }}@if ($options['required'] ?? false) <span aria-hidden="true">*</span>@endif</label>
                                @if ($options['hint'] ?? false)<p class="pg-text-field__supporting" id="org-{{ $field }}-hint">{{ text('polygon::panel.organizations.hints.' . $field) }}</p>@endif
                                @if ($error)<p class="pg-text-field__error" id="org-{{ $field }}-error">{{ $error }}</p>@endif
                            </div>
                        @endforeach
                        @if ($group === 'basic')
                            @if ($organization?->isDepartment())
                                <input type="hidden" name="parent" value="{{ $parent?->token }}">
                            @else
                                <div @class(['pg-text-field', 'pg-text-field--invalid' => $errors->has('parent')])>
                                    <select class="pg-text-field__input" id="org-parent" name="parent" @disabled($organization?->isHero())>
                                        <option value="">{{ text('polygon::panel.organizations.top_level') }}</option>
                                        @include('polygon::panel.organizations.options', ['rows' => $parents, 'selected' => old('parent', $parent?->token)])
                                    </select>
                                    <label class="pg-text-field__label" for="org-parent">{{ text('polygon::panel.organizations.fields.parent') }}</label>
                                </div>
                            @endif
                            <div @class(['pg-text-field', 'pg-text-field--invalid' => $errors->has('unit_type')])>
                                @php($currentType = $organization?->unitType)
                                <select class="pg-text-field__input" id="org-unit-type" name="unit_type">
                                    <option value="">{{ text('polygon::panel.organizations.no_unit_type') }}</option>
                                    @foreach ($currentType !== null && ! $unitTypes->contains($currentType) ? $unitTypes->concat([$currentType]) : $unitTypes as $unitType)
                                        <option value="{{ $unitType->token }}" @selected(old('unit_type', $currentType?->token) === $unitType->token)>{{ $unitType->name }}</option>
                                    @endforeach
                                </select>
                                <label class="pg-text-field__label" for="org-unit-type">{{ text('polygon::panel.organizations.fields.unit_type') }}</label>
                            </div>
                            @php($error = $errors->first('color'))
                            <div @class(['pg-text-field', 'pg-text-field--invalid' => $error])>
                                <input class="pg-text-field__input" id="org-color" name="color" value="{{ $value('color') }}" maxlength="7" placeholder=" " autocomplete="off" pattern="#[0-9a-fA-F]{6}" aria-describedby="org-color-hint{{ $error ? ' org-color-error' : '' }}" @if ($error) aria-invalid="true" @endif>
                                <label class="pg-text-field__label" for="org-color">{{ text('polygon::panel.organizations.fields.color') }}</label>
                                <p class="pg-text-field__supporting" id="org-color-hint">{{ text('polygon::panel.organizations.hints.color') }}</p>
                                @if ($error)<p class="pg-text-field__error" id="org-color-error">{{ $error }}</p>@endif
                            </div>
                        @endif
                        @if ($group === 'address')
                            @php($error = $errors->first('country_code'))
                            <div @class(['pg-text-field', 'pg-text-field--invalid' => $error])>
                                <select class="pg-text-field__input" id="org-country_code" name="country_code" autocomplete="country" @if ($error) aria-invalid="true" aria-describedby="org-country_code-error" @endif>
                                    <option value="">{{ text('polygon::panel.organizations.no_country') }}</option>
                                    @foreach ($countries as $country)
                                        <option value="{{ $country->alpha_code_2 }}" @selected(strtoupper($value('country_code')) === $country->alpha_code_2)>{{ $country->name }}</option>
                                    @endforeach
                                </select>
                                <label class="pg-text-field__label" for="org-country_code">{{ text('polygon::panel.organizations.fields.country_code') }}</label>
                                @if ($error)<p class="pg-text-field__error" id="org-country_code-error">{{ $error }}</p>@endif
                            </div>
                        @endif
                    </div>
                </fieldset>
            @endforeach
        </fieldset>
        <section class="pg-card pg-card--outlined pg-panel__group pg-panel__attributes" aria-labelledby="org-attributes">
            <h2 class="pg-card__title" id="org-attributes">{{ text('polygon::forms.attributes.title') }}</h2>
            @if ($canManage)
                <p class="pg-card__text">{{ text('polygon::forms.attributes.lead') }}</p>
            @endif
            <x-polygon::attributes-editor :items="$customAttributes" :readonly="! $canManage" />
        </section>
        @if ($canManage)
            <div class="pg-panel__form-actions">
                <button class="pg-button" type="submit"><x-polygon::icon name="save" />{{ text($organization ? 'polygon::panel.organizations.save' : 'polygon::panel.organizations.create_action') }}</button>
            </div>
        @endif
    </form>

    @if ($organization !== null)
        <section class="pg-panel__section pg-card pg-card--outlined pg-panel__logo" aria-labelledby="org-logo-title" id="org-logo">
            <h2 class="pg-card__title" id="org-logo-title">{{ text('polygon::panel.organizations.logo.title') }}</h2>
            <p class="pg-card__text">{{ text('polygon::panel.organizations.logo.lead') }}</p>
            @if ($logoVersion !== null)
                <img class="pg-panel__logo-image" src="{{ route('polygon.organizations.logo', ['organization' => $organization->token, 'v' => $logoVersion]) }}" alt="{{ text('polygon::panel.organizations.logo.alt', ['name' => $organization->name]) }}">
            @elseif ($inheritedLogo !== null)
                <p class="pg-panel__muted">{{ text('polygon::panel.organizations.logo.inherited', ['name' => $inheritedLogo->name]) }}</p>
            @else
                <p class="pg-panel__muted">{{ text('polygon::panel.organizations.logo.none') }}</p>
            @endif
            @if ($canManage)
                <form method="POST" action="{{ route('polygon.organizations.logo.store', ['organization' => $organization->token]) }}" enctype="multipart/form-data" class="pg-panel__logo-upload">
                    @csrf
                    <label class="pg-panel__file">
                        <span>{{ text('polygon::panel.organizations.logo.file') }}</span>
                        <input type="file" name="logo" accept="image/png,image/jpeg" required aria-describedby="org-logo-hint" @if ($errors->has('logo')) aria-invalid="true" @endif>
                    </label>
                    <p class="pg-panel__muted pg-body-small" id="org-logo-hint">{{ text('polygon::panel.organizations.logo.hint', ['size' => local_number(\Simplysmart\Polygon\Organizations\OrganizationLogo::MAX_KILOBYTES)]) }}</p>
                    <p class="pg-panel__button-row">
                        <button class="pg-button pg-button--tonal" type="submit"><x-polygon::icon name="upload" />{{ text('polygon::panel.organizations.logo.upload') }}</button>
                        @if ($logoVersion !== null)
                            <button class="pg-button pg-button--text pg-panel__danger" type="submit" form="org-logo-remove"><x-polygon::icon name="delete" />{{ text('polygon::panel.organizations.logo.remove') }}</button>
                        @endif
                    </p>
                </form>
                @if ($logoVersion !== null)
                    <form id="org-logo-remove" method="POST" action="{{ route('polygon.organizations.logo.destroy', ['organization' => $organization->token]) }}" hidden>
                        @csrf
                        @method('DELETE')
                    </form>
                @endif
            @endif
        </section>

        @php($changeMembers = $canManage && ! $organization->isHero())
        <section class="pg-panel__section" aria-labelledby="org-members" id="org-members-section">
            <h2 class="pg-title-large" id="org-members">{{ text('polygon::panel.organizations.members_title', ['count' => local_number(count($members))]) }}</h2>
            @if ($canManage && $organization->isHero())
                <p class="pg-panel__muted">{{ text('polygon::panel.organizations.member.hero') }}</p>
            @endif
            @if ($changeMembers && $organization->is_active)
                <form class="pg-panel__section pg-card pg-card--outlined" method="POST" action="{{ route('polygon.organizations.members.store', ['organization' => $organization->token]) }}">
                    @csrf
                    <h3 class="pg-card__title">{{ text('polygon::panel.organizations.member.add') }}</h3>
                    <p class="pg-card__text">{{ text('polygon::panel.organizations.member.add_lead') }}</p>
                    <div class="pg-panel__fields pg-panel__fields--row">
                        <div @class(['pg-text-field', 'pg-text-field--invalid' => $errors->has('member_zone')])>
                            <select class="pg-text-field__input" id="member-zone" name="member_zone" required>
                                @foreach ($memberZones as $memberZone)
                                    <option value="{{ $memberZone->name }}" @selected(old('member_zone') === $memberZone->name)>{{ $memberZone->name }}</option>
                                @endforeach
                            </select>
                            <label class="pg-text-field__label" for="member-zone">{{ text('polygon::panel.organizations.member.member_zone') }}</label>
                        </div>
                        <div @class(['pg-text-field', 'pg-text-field--invalid' => $errors->has('member_email')])>
                            <input class="pg-text-field__input" id="member-email" type="email" name="member_email" value="{{ old('member_email') }}" required maxlength="255" autocomplete="off" placeholder=" ">
                            <label class="pg-text-field__label" for="member-email">{{ text('polygon::panel.organizations.member.member_email') }}</label>
                        </div>
                    </div>
                    <p><button class="pg-button" type="submit"><x-polygon::icon name="add" />{{ text('polygon::panel.organizations.member.add') }}</button></p>
                </form>
            @endif
            <div class="pg-table-wrap" tabindex="0" role="region" aria-labelledby="org-members">
                <table class="pg-table">
                    <thead>
                        <tr>
                            <th scope="col">{{ text('polygon::panel.zones.account') }}</th>
                            <th scope="col">{{ text('polygon::panel.zones.zone') }}</th>
                            <th scope="col">{{ text('polygon::panel.organizations.member.roles') }}</th>
                            <th scope="col">{{ text('polygon::panel.zones.state_label') }}</th>
                            <th scope="col">{{ text('polygon::panel.organizations.since') }}</th>
                            @if ($changeMembers)
                                <th scope="col"><span class="pg-visually-hidden">{{ text('polygon::panel.organizations.actions') }}</span></th>
                            @endif
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($members as ['zone' => $zone, 'account' => $account, 'roles' => $roles, 'since' => $since])
                            <tr>
                                <th scope="row"><span class="pg-panel__person"><span>{{ $account->displayName() }}</span><span class="pg-panel__muted">{{ $account->emailAddress() }}</span></span></th>
                                <td>{{ $zone->name }}</td>
                                <td>
                                    @if ($roles === [])
                                        <span class="pg-panel__muted">{{ text('polygon::panel.organizations.member.no_roles') }}</span>
                                    @else
                                        <ul class="pg-panel__chips">
                                            @foreach ($roles as $role)
                                                <li class="pg-badge">{{ $zone->roleLabel($role) }}</li>
                                            @endforeach
                                        </ul>
                                    @endif
                                </td>
                                <td>@include('polygon::panel.account-state', ['account' => $account])</td>
                                <td class="pg-panel__nowrap">{{ $since ? local_date($since) : '—' }}</td>
                                @if ($changeMembers)
                                    <td class="pg-panel__actions-cell">
                                        <form method="POST" action="{{ route('polygon.organizations.members.destroy', ['organization' => $organization->token, 'managedZone' => $zone->name, 'account' => $account->token]) }}">
                                            @csrf
                                            @method('DELETE')
                                            <button class="pg-icon-button" type="submit" aria-label="{{ text('polygon::panel.organizations.member.remove', ['name' => $account->displayName()]) }}" title="{{ text('polygon::panel.organizations.member.remove_hint') }}"><x-polygon::icon name="close" /></button>
                                        </form>
                                    </td>
                                @endif
                            </tr>
                        @empty
                            <tr><td colspan="{{ $changeMembers ? 6 : 5 }}">{{ text('polygon::panel.organizations.no_members') }}</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>
    @endif
@endsection
