{{-- Sekcja „Typy jednostek” (Http\Controllers\Panel\UnitTypeController): karty typów z ikoną, kodem, prefiksem numeru,
znacznikami, liczbą jednostek i stanem; z `settings.manage` dodanie typu, zmiana w rozwijanym formularzu oraz włączenie
i wyłączenie. $types: Collection<Models\OrganizationUnitType> z `units_count`, $icons, $canManage. --}}
@extends('polygon::layouts.panel')

@section('title', text('polygon::panel.sections.unit_types.label'))

@section('content')
    <p class="pg-panel__lead pg-body-large">{{ text('polygon::panel.unit_types.lead') }}</p>

    @if ($canManage)
        <form class="pg-panel__section pg-card pg-card--outlined" method="POST" action="{{ route('polygon.unit-types.store') }}">
            @csrf
            <h2 class="pg-card__title">{{ text('polygon::panel.unit_types.create') }}</h2>
            @include('polygon::panel.unit-types.fields', ['type' => null, 'form' => 'new'])
            <p><button class="pg-button" type="submit"><x-polygon::icon name="add" />{{ text('polygon::panel.unit_types.create') }}</button></p>
        </form>
    @endif

    <h2 class="pg-panel__heading">{{ text('polygon::panel.unit_types.count', ['count' => local_number($types->count())]) }}</h2>
    @if ($types->isEmpty())
        <p class="pg-panel__muted">{{ text('polygon::panel.unit_types.empty') }}</p>
    @else
        <ul class="pg-panel__entries">
            @foreach ($types as $type)
                <li class="pg-panel__entry pg-card pg-card--outlined" aria-labelledby="type-{{ $type->token }}">
                    <div class="pg-panel__entry-head">
                        <span class="pg-panel__entry-icon"><x-polygon::icon :name="$type->iconName()" /></span>
                        <div class="pg-panel__entry-text">
                            <h3 class="pg-panel__entry-name pg-title-medium" id="type-{{ $type->token }}">{{ $type->name }} <span class="pg-panel__muted"><code>{{ $type->code }}</code></span></h3>
                            <p class="pg-panel__entry-meta">
                                <span @class(['pg-badge', 'pg-badge--success' => $type->is_active])>{{ text($type->is_active ? 'polygon::panel.unit_types.active' : 'polygon::panel.unit_types.inactive') }}</span>
                                @if ($type->number_prefix !== '')
                                    <span class="pg-badge">{{ text('polygon::panel.unit_types.prefix', ['prefix' => $type->number_prefix]) }}</span>
                                @endif
                                @if ($type->is_internal)
                                    <span class="pg-badge pg-badge--info">{{ text('polygon::panel.unit_types.internal') }}</span>
                                @endif
                                <span class="pg-badge">{{ text($type->is_public ? 'polygon::panel.unit_types.public' : 'polygon::panel.unit_types.hidden') }}</span>
                                <span class="pg-panel__muted">{{ text('polygon::panel.unit_types.units', ['count' => local_number($type->units_count ?? 0)]) }}</span>
                            </p>
                        </div>
                    </div>
                    @if ($canManage)
                        <div class="pg-panel__entry-actions">
                            <details class="pg-panel__entry-details" @if (old('_form') === $type->token) open @endif>
                                <summary class="pg-button pg-button--text"><x-polygon::icon name="edit" />{{ text('polygon::panel.unit_types.edit') }}</summary>
                                <form method="POST" action="{{ route('polygon.unit-types.update', ['unitType' => $type->token]) }}" class="pg-panel__fields">
                                    @csrf
                                    @method('PUT')
                                    @include('polygon::panel.unit-types.fields', ['type' => $type, 'form' => $type->token])
                                    <p><button class="pg-button" type="submit"><x-polygon::icon name="save" />{{ text('polygon::panel.unit_types.save') }}</button></p>
                                </form>
                            </details>
                            <form method="POST" action="{{ route('polygon.unit-types.active', ['unitType' => $type->token]) }}">
                                @csrf
                                <input type="hidden" name="active" value="{{ $type->is_active ? 0 : 1 }}">
                                <button @class(['pg-button', 'pg-button--text', 'pg-panel__danger' => $type->is_active]) type="submit">{{ text($type->is_active ? 'polygon::panel.unit_types.disable' : 'polygon::panel.unit_types.enable') }}</button>
                            </form>
                        </div>
                    @endif
                </li>
            @endforeach
        </ul>
    @endif
@endsection
