{{-- Wyszukiwarka panelu (Http\Controllers\Panel\SearchController): pole wyszukiwania, zakładki zakresów (wszystkie albo
jeden Panel\Search\SearchScope, do którego konto ma uprawnienie) i grupy wyników z łączem do kolejnych wyników zakresu
albo do pełnej listy. $term, $scope: ?SearchScope, $scopes: list<SearchScope>, $groups: list<SearchResultGroup>, $tooShort. --}}
@extends('polygon::layouts.panel')

@section('title', text('polygon::panel.search.title'))

@section('content')
    <p class="pg-panel__lead pg-body-large">{{ text('polygon::panel.search.lead') }}</p>

    <form class="pg-panel__filters" method="GET" action="{{ route('polygon.search') }}" role="search">
        @if ($scope !== null)
            <input type="hidden" name="scope" value="{{ $scope->value }}">
        @endif
        <div class="pg-text-field">
            <input class="pg-text-field__input" id="search-term" type="search" name="q" value="{{ $term }}" minlength="{{ \Simplysmart\Polygon\Panel\Search\PanelSearch::MIN_LENGTH }}" maxlength="100" autocomplete="off" placeholder=" ">
            <label class="pg-text-field__label" for="search-term">{{ text('polygon::panel.search.field') }}</label>
        </div>
        <button class="pg-button pg-button--tonal" type="submit"><x-polygon::icon name="search" />{{ text('polygon::panel.search.submit') }}</button>
    </form>

    <nav class="pg-panel__tabs pg-tabs" aria-label="{{ text('polygon::panel.search.scopes_label') }}">
        <a class="pg-tabs__tab" href="{{ route('polygon.search', ['q' => $term]) }}" @if ($scope === null) aria-current="page" @endif>{{ text('polygon::panel.search.all') }}</a>
        @foreach ($scopes as $option)
            <a class="pg-tabs__tab" href="{{ route('polygon.search', ['q' => $term, 'scope' => $option->value]) }}" @if ($option === $scope) aria-current="page" @endif>{{ $option->label() }}</a>
        @endforeach
    </nav>

    @if ($term === '')
        <p class="pg-panel__muted">{{ text('polygon::panel.search.empty_term') }}</p>
    @elseif ($tooShort)
        <p class="pg-panel__muted" role="status">{{ text('polygon::panel.search.too_short', ['min' => \Simplysmart\Polygon\Panel\Search\PanelSearch::MIN_LENGTH]) }}</p>
    @elseif ($groups === [])
        <p class="pg-panel__muted" role="status">{{ text('polygon::panel.search.none', ['term' => $term]) }}</p>
    @else
        <p class="pg-visually-hidden" role="status">{{ text('polygon::panel.search.found', ['count' => array_sum(array_map(static fn($group) => count($group->results), $groups))]) }}</p>
        @foreach ($groups as $group)
            <section class="pg-panel__section pg-card pg-card--outlined pg-panel__results" aria-labelledby="results-{{ $group->scope->value }}">
                <h2 class="pg-card__title pg-panel__results-title" id="results-{{ $group->scope->value }}"><x-polygon::icon :name="$group->scope->icon()" />{{ $group->scope->label() }}</h2>
                <ul class="pg-panel__results-list">
                    @foreach ($group->results as $result)
                        <li>
                            <a class="pg-panel__result" href="{{ $result->url }}">
                                <span class="pg-panel__result-label">{{ $result->label }}@if ($result->badge !== null) <span class="pg-badge">{{ $result->badge }}</span>@endif</span>
                                @if ($result->description !== '')
                                    <span class="pg-panel__muted">{{ $result->description }}</span>
                                @endif
                            </a>
                        </li>
                    @endforeach
                </ul>
                @if ($scope === null && $group->more)
                    <p class="pg-panel__results-more"><a class="pg-button pg-button--text" href="{{ route('polygon.search', ['q' => $term, 'scope' => $group->scope->value]) }}">{{ text('polygon::panel.search.more', ['scope' => $group->scope->label()]) }}</a></p>
                @elseif ($group->moreUrl !== null)
                    <p class="pg-panel__results-more"><a class="pg-button pg-button--text" href="{{ $group->moreUrl }}">{{ text('polygon::panel.search.full_list', ['scope' => $group->scope->label()]) }}</a></p>
                @endif
            </section>
        @endforeach
    @endif
@endsection
