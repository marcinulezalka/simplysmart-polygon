{{-- Kursy walut (PLN za 1 jednostkę): filtr waluty, dodanie kursu ręcznego i pobranie z NBP ($canManage), tabela stronicowana
z usunięciem kursu ręcznego. $currencies, $currency: ?Currency, $rates: LengthAwarePaginator<ExchangeRate>. --}}
<form class="pg-panel__filters" method="GET">
    <div class="pg-text-field pg-panel__filter-field">
        <select class="pg-text-field__input" id="filter-currency" name="currency">
            <option value="">{{ text('polygon::panel.dictionaries.all') }}</option>
            @foreach ($currencies as $option)
                <option value="{{ $option->alpha_code_3 }}" @selected($currency?->id === $option->id)>{{ $option->alpha_code_3 }} — {{ $option->name }}</option>
            @endforeach
        </select>
        <label class="pg-text-field__label" for="filter-currency">{{ text('polygon::panel.dictionaries.currency') }}</label>
    </div>
    <button class="pg-button pg-button--tonal" type="submit">{{ text('polygon::panel.dictionaries.filter') }}</button>
</form>

@if ($canManage)
    <div class="pg-panel__forms">
        <form class="pg-card pg-card--outlined" method="POST" action="{{ route('polygon.dictionaries.exchange-rates.store') }}">
            @csrf
            <h2 class="pg-card__title">{{ text('polygon::panel.dictionaries.rate_add') }}</h2>
            <p class="pg-card__text">{{ text('polygon::panel.dictionaries.rate_add_lead') }}</p>
            <div class="pg-panel__fields">
                <div class="pg-text-field">
                    <select class="pg-text-field__input" id="rate-currency" name="currency" required>
                        @foreach ($currencies as $option)
                            <option value="{{ $option->alpha_code_3 }}" @selected($currency?->id === $option->id)>{{ $option->alpha_code_3 }}</option>
                        @endforeach
                    </select>
                    <label class="pg-text-field__label" for="rate-currency">{{ text('polygon::panel.dictionaries.currency') }}</label>
                </div>
                <div class="pg-text-field">
                    <input class="pg-text-field__input" id="rate-date" type="date" name="date" value="{{ old('date', now()->toDateString()) }}" max="{{ now()->toDateString() }}" required placeholder=" ">
                    <label class="pg-text-field__label" for="rate-date">{{ text('polygon::panel.dictionaries.date') }}</label>
                </div>
                <div class="pg-text-field">
                    <input class="pg-text-field__input" id="rate-value" name="rate" inputmode="decimal" value="{{ old('rate') }}" required placeholder=" " aria-describedby="rate-value-hint">
                    <label class="pg-text-field__label" for="rate-value">{{ text('polygon::panel.dictionaries.rate') }}</label>
                    <p class="pg-text-field__supporting" id="rate-value-hint">{{ text('polygon::panel.dictionaries.rate_hint') }}</p>
                </div>
            </div>
            <div class="pg-card__footer"><button class="pg-button pg-button--tonal" type="submit">{{ text('polygon::panel.dictionaries.add') }}</button></div>
        </form>
        <form class="pg-card pg-card--filled" method="POST" action="{{ route('polygon.dictionaries.exchange-rates.sync') }}">
            @csrf
            <h2 class="pg-card__title">{{ text('polygon::panel.dictionaries.rates_sync') }}</h2>
            <p class="pg-card__text">{{ text('polygon::panel.dictionaries.rates_sync_lead') }}</p>
            <div class="pg-card__footer"><button class="pg-button" type="submit">{{ text('polygon::panel.dictionaries.sync') }}</button></div>
        </form>
    </div>
@endif

<div class="pg-table-wrap" tabindex="0" role="region" aria-label="{{ text('polygon::panel.dictionaries.tabs.exchange-rates') }}">
    <table class="pg-table">
        <thead>
            <tr>
                <th scope="col">{{ text('polygon::panel.dictionaries.date') }}</th>
                <th scope="col">{{ text('polygon::panel.dictionaries.currency') }}</th>
                <th scope="col" class="pg-table__number">{{ text('polygon::panel.dictionaries.rate') }}</th>
                <th scope="col">{{ text('polygon::panel.dictionaries.source') }}</th>
                @if ($canManage)<th scope="col"><span class="pg-visually-hidden">{{ text('polygon::panel.dictionary_updates.actions') }}</span></th>@endif
            </tr>
        </thead>
        <tbody>
            @forelse ($rates as $rate)
                <tr>
                    <th scope="row">{{ local_date($rate->rate_date) }}</th>
                    <td>{{ $rate->currency->alpha_code_3 }}</td>
                    <td class="pg-table__number">{{ local_number((float) $rate->rate, 4) }}</td>
                    <td>{{ $rate->source->label() }}@if ($rate->table_number) <span class="pg-body-small">({{ $rate->table_number }})</span>@endif</td>
                    @if ($canManage)
                        <td class="pg-panel__actions-cell">
                            @if ($rate->source === \Simplysmart\Polygon\Enums\ExchangeRateSource::Manual)
                                <form method="POST" action="{{ route('polygon.dictionaries.exchange-rates.destroy', ['rate' => $rate->token]) }}">
                                    @csrf
                                    @method('DELETE')
                                    <button class="pg-button pg-button--text" type="submit">{{ text('polygon::panel.dictionaries.remove') }}<span class="pg-visually-hidden">: {{ $rate->name }}</span></button>
                                </form>
                            @endif
                        </td>
                    @endif
                </tr>
            @empty
                <tr><td colspan="5">{{ text('polygon::panel.dictionaries.rates_empty') }}</td></tr>
            @endforelse
        </tbody>
    </table>
</div>
@if ($rates->hasPages())
    <nav class="pg-panel__pager" aria-label="{{ text('polygon::panel.dictionaries.pages') }}">
        @if ($rates->previousPageUrl())<a class="pg-button pg-button--outlined" href="{{ $rates->previousPageUrl() }}" rel="prev">{{ text('polygon::panel.dictionaries.previous') }}</a>@endif
        <span class="pg-body-medium">{{ text('polygon::panel.dictionaries.page', ['page' => $rates->currentPage(), 'pages' => $rates->lastPage()]) }}</span>
        @if ($rates->nextPageUrl())<a class="pg-button pg-button--outlined" href="{{ $rates->nextPageUrl() }}" rel="next">{{ text('polygon::panel.dictionaries.next') }}</a>@endif
    </nav>
@endif
