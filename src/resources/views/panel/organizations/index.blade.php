{{-- Sekcja „Organizacje” (Http\Controllers\Panel\OrganizationController::index): drzewo organizacji (wcięcie według
głębokości) z NIP-em, miejscowością, liczbą członków i stanem; odnośnik do karty organizacji, a przy `organizations.manage`
nowa organizacja (także pod wskazaną) oraz wyłączenie i włączenie. $tree: list<array{organization: Models\Organization,
depth: int}>, $canManage. --}}
@extends('polygon::layouts.panel')

@section('title', text('polygon::panel.sections.organizations.label'))

@section('content')
    <div class="pg-panel__intro">
        <p class="pg-panel__lead pg-body-large">{{ text('polygon::panel.organizations.lead') }}</p>
        @if ($canManage)
            <a class="pg-button" href="{{ route('polygon.organizations.create') }}"><x-polygon::icon name="add" />{{ text('polygon::panel.organizations.create') }}</a>
        @endif
    </div>
    <p class="pg-panel__count pg-body-medium">{{ text('polygon::panel.organizations.count', ['count' => local_number(count($tree))]) }}</p>
    <div class="pg-table-wrap" tabindex="0" role="region" aria-label="{{ text('polygon::panel.sections.organizations.label') }}">
        <table class="pg-table">
            <thead>
                <tr>
                    <th scope="col">{{ text('polygon::panel.organizations.name') }}</th>
                    <th scope="col">{{ text('polygon::panel.organizations.fields.nip') }}</th>
                    <th scope="col">{{ text('polygon::panel.organizations.fields.city') }}</th>
                    <th scope="col" class="pg-table__number">{{ text('polygon::panel.organizations.members') }}</th>
                    <th scope="col">{{ text('polygon::panel.organizations.state_label') }}</th>
                    <th scope="col"><span class="pg-visually-hidden">{{ text('polygon::panel.organizations.actions') }}</span></th>
                </tr>
            </thead>
            <tbody>
                @forelse ($tree as ['organization' => $organization, 'depth' => $depth])
                    @php($active = $organization->is_active === true)
                    <tr>
                        <th scope="row">
                            <span class="pg-panel__tree" style="--pg-depth: {{ $depth }}">
                                @if ($depth > 0)<span class="pg-panel__tree-mark" aria-hidden="true"></span>@endif
                                <span class="pg-panel__person">
                                    <a href="{{ route('polygon.organizations.show', ['organization' => $organization->token]) }}">{{ $organization->name }}</a>
                                    <span class="pg-panel__muted">
                                        @if ($depth > 0)<span class="pg-visually-hidden">{{ text('polygon::panel.organizations.level', ['level' => $depth + 1]) }}</span>@endif
                                        {{ $organization->short_name }}
                                        @if ($organization->isHero())<span class="pg-badge pg-badge--info">{{ text('polygon::panel.organizations.hero') }}</span>@endif
                                        @if ($organization->isDepartment())<span class="pg-badge">{{ text('polygon::panel.organizations.department') }}</span>@endif
                                    </span>
                                </span>
                            </span>
                        </th>
                        <td class="pg-panel__nowrap">{{ $organization->nip }}</td>
                        <td>{{ $organization->city }}</td>
                        <td class="pg-table__number">{{ local_number((int) $organization->members_count) }}</td>
                        <td>
                            @if ($active)
                                <span class="pg-badge pg-badge--success">{{ text('polygon::panel.organizations.state.active') }}</span>
                            @else
                                <span class="pg-badge pg-badge--danger">{{ text('polygon::panel.organizations.state.inactive') }}</span>
                            @endif
                        </td>
                        <td class="pg-panel__actions-cell">
                            @if ($canManage && $active && ! $organization->isDepartment())
                                <a class="pg-icon-button" href="{{ route('polygon.organizations.create', ['parent' => $organization->token]) }}" aria-label="{{ text('polygon::panel.organizations.add_below', ['name' => $organization->name]) }}" title="{{ text('polygon::panel.organizations.add_below', ['name' => $organization->name]) }}"><x-polygon::icon name="add" /></a>
                            @endif
                            @if ($canManage && ! $organization->isHero())
                                <form method="POST" action="{{ route('polygon.organizations.active', ['organization' => $organization->token]) }}">
                                    @csrf
                                    <input type="hidden" name="active" value="{{ $active ? 0 : 1 }}">
                                    <button class="pg-button pg-button--text" type="submit">{{ text($active ? 'polygon::panel.organizations.disable' : 'polygon::panel.organizations.enable') }}<span class="pg-visually-hidden">: {{ $organization->name }}</span></button>
                                </form>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6">{{ text('polygon::panel.organizations.empty') }}</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
@endsection
