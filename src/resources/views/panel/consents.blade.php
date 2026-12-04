{{-- Sekcja „Zgody cookies” (Http\Controllers\Panel\ConsentController): podsumowanie decyzji i kategorii z ostatnich $days
dni (liczba i odsetek z paskiem postępu) oraz rejestr zgód od najnowszych z wyszukiwaniem po identyfikatorze zgody
z ciasteczka. $decisions: array<decyzja, int>, $categories: array<kategoria, int>, $decisionCases, $categoryCases,
$consents: LengthAwarePaginator<Models\CookieConsent>, $search, $days, $version. --}}
@extends('polygon::layouts.panel')

@section('title', text('polygon::panel.sections.consents.label'))

@section('content')
    @php($total = array_sum($decisions))
    @php($percent = static fn (int $count): int => $total > 0 ? (int) round($count * 100 / $total) : 0)
    <p class="pg-panel__lead pg-body-large">{{ text('polygon::panel.consents.lead', ['version' => $version]) }}</p>

    <section class="pg-panel__section" aria-labelledby="consents-summary">
        <h2 class="pg-title-large" id="consents-summary">{{ text('polygon::panel.consents.summary', ['days' => $days, 'count' => local_number($total)]) }}</h2>
        <ul class="pg-panel__cards pg-panel__stats">
            @foreach ($decisionCases as $decision)
                <li class="pg-card pg-card--outlined pg-panel__stat">
                    <span class="pg-card__text">{{ $decision->label() }}</span>
                    <span class="pg-headline-medium">{{ local_number($decisions[$decision->value]) }}</span>
                    <progress class="pg-progress" max="100" value="{{ $percent($decisions[$decision->value]) }}" aria-label="{{ $decision->label() }}">{{ $percent($decisions[$decision->value]) }}%</progress>
                    <span class="pg-panel__muted">{{ text('polygon::panel.consents.share', ['percent' => $percent($decisions[$decision->value])]) }}</span>
                </li>
            @endforeach
        </ul>
        <h3 class="pg-title-medium pg-panel__subtitle">{{ text('polygon::panel.consents.categories') }}</h3>
        <ul class="pg-panel__cards pg-panel__stats">
            @foreach ($categoryCases as $category)
                <li class="pg-card pg-card--filled pg-panel__stat">
                    <span class="pg-card__text">{{ $category->label() }}</span>
                    <span class="pg-headline-medium">{{ $percent($categories[$category->value]) }}%</span>
                    <progress class="pg-progress" max="100" value="{{ $percent($categories[$category->value]) }}" aria-label="{{ $category->label() }}">{{ $percent($categories[$category->value]) }}%</progress>
                    <span class="pg-panel__muted">{{ text('polygon::panel.consents.of_total', ['count' => local_number($categories[$category->value])]) }}</span>
                </li>
            @endforeach
        </ul>
    </section>

    <section class="pg-panel__section" aria-labelledby="consents-register">
        <h2 class="pg-title-large" id="consents-register">{{ text('polygon::panel.consents.register') }}</h2>
        <form class="pg-panel__filters" method="GET" role="search">
            <div class="pg-text-field">
                <input class="pg-text-field__input" id="consent-id" type="search" name="id" value="{{ $search }}" maxlength="36" autocomplete="off" spellcheck="false" placeholder=" " aria-describedby="consent-id-hint">
                <label class="pg-text-field__label" for="consent-id">{{ text('polygon::panel.consents.id') }}</label>
                <p class="pg-text-field__supporting" id="consent-id-hint">{{ text('polygon::panel.consents.id_hint') }}</p>
            </div>
            <button class="pg-button pg-button--tonal" type="submit">{{ text('polygon::panel.zones.search_action') }}</button>
        </form>
        <p class="pg-panel__count pg-body-medium" role="status">{{ text('polygon::panel.consents.count', ['count' => local_number($consents->total())]) }}</p>
        <div class="pg-table-wrap" tabindex="0" role="region" aria-labelledby="consents-register">
            <table class="pg-table">
                <thead>
                    <tr>
                        <th scope="col">{{ text('polygon::panel.consents.at') }}</th>
                        <th scope="col">{{ text('polygon::panel.consents.id') }}</th>
                        <th scope="col" class="pg-table__number">{{ text('polygon::panel.consents.version') }}</th>
                        <th scope="col">{{ text('polygon::panel.consents.decision') }}</th>
                        <th scope="col">{{ text('polygon::panel.consents.categories') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($consents as $consent)
                        <tr>
                            <th scope="row" class="pg-panel__nowrap">{{ local_date($consent->recorded_at, 'L LTS') }}</th>
                            <td><code class="pg-panel__code">{{ $consent->consent_id }}</code></td>
                            <td class="pg-table__number">{{ $consent->version }}</td>
                            <td>{{ $consent->decision->label() }}</td>
                            <td>
                                <ul class="pg-panel__chips">
                                    @foreach ($categoryCases as $category)
                                        @if (in_array($category->value, $consent->categories, true))<li class="pg-badge">{{ $category->label() }}</li>@endif
                                    @endforeach
                                </ul>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5">{{ text('polygon::panel.consents.empty') }}</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @include('polygon::panel.pager', ['paginator' => $consents])
    </section>
@endsection
