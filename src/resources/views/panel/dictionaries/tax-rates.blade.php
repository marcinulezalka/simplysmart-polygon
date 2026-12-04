{{-- Stawki VAT kraju od najnowszych: nowa stawka (nowa podstawowa kończy poprzednią) i zakończenie stawki ($canManage).
$countries, $country: ?Country, $taxRates, $taxTypes. --}}
@include('polygon::panel.dictionaries.country-filter')

@if ($canManage && $country !== null)
    <form class="pg-panel__section pg-card pg-card--outlined" method="POST" action="{{ route('polygon.dictionaries.tax-rates.store') }}">
        @csrf
        <input type="hidden" name="country" value="{{ $country->alpha_code_2 }}">
        <h2 class="pg-card__title">{{ text('polygon::panel.dictionaries.tax_add') }}</h2>
        <p class="pg-card__text">{{ text('polygon::panel.dictionaries.tax_add_lead') }}</p>
        <div class="pg-panel__fields pg-panel__fields--row">
            <div class="pg-text-field">
                <select class="pg-text-field__input" id="tax-type" name="type" required>
                    @foreach ($taxTypes as $type)
                        <option value="{{ $type->value }}" @selected(old('type') === $type->value)>{{ $type->label() }}</option>
                    @endforeach
                </select>
                <label class="pg-text-field__label" for="tax-type">{{ text('polygon::panel.dictionaries.type') }}</label>
            </div>
            <div class="pg-text-field">
                <input class="pg-text-field__input" id="tax-rate" name="rate" inputmode="decimal" value="{{ old('rate') }}" placeholder=" " aria-describedby="tax-rate-hint">
                <label class="pg-text-field__label" for="tax-rate">{{ text('polygon::panel.dictionaries.percent') }}</label>
                <p class="pg-text-field__supporting" id="tax-rate-hint">{{ text('polygon::panel.dictionaries.percent_hint') }}</p>
            </div>
            <div class="pg-text-field">
                <input class="pg-text-field__input" id="tax-from" type="date" name="valid_from" value="{{ old('valid_from') }}" required placeholder=" ">
                <label class="pg-text-field__label" for="tax-from">{{ text('polygon::panel.dictionaries.valid_from') }}</label>
            </div>
            <div class="pg-text-field">
                <input class="pg-text-field__input" id="tax-note" name="note" value="{{ old('note') }}" maxlength="255" placeholder=" ">
                <label class="pg-text-field__label" for="tax-note">{{ text('polygon::panel.dictionaries.note') }}</label>
            </div>
        </div>
        <div class="pg-card__footer"><button class="pg-button pg-button--tonal" type="submit">{{ text('polygon::panel.dictionaries.add') }}</button></div>
    </form>
@endif

<div class="pg-table-wrap" tabindex="0" role="region" aria-label="{{ text('polygon::panel.dictionaries.tabs.tax-rates') }}">
    <table class="pg-table">
        <thead>
            <tr>
                <th scope="col">{{ text('polygon::panel.dictionaries.type') }}</th>
                <th scope="col" class="pg-table__number">{{ text('polygon::panel.dictionaries.percent') }}</th>
                <th scope="col">{{ text('polygon::panel.dictionaries.valid_from') }}</th>
                <th scope="col">{{ text('polygon::panel.dictionaries.valid_to') }}</th>
                <th scope="col">{{ text('polygon::panel.dictionaries.note') }}</th>
                @if ($canManage)<th scope="col">{{ text('polygon::panel.dictionaries.end') }}</th>@endif
            </tr>
        </thead>
        <tbody>
            @forelse ($taxRates as $rate)
                <tr>
                    <th scope="row">{{ $rate->type->label() }}</th>
                    <td class="pg-table__number">{{ $rate->name }}</td>
                    <td>{{ local_date($rate->valid_from) }}</td>
                    <td>{{ $rate->valid_to === null ? '—' : local_date($rate->valid_to) }}</td>
                    <td>{{ $rate->note ?? '' }}</td>
                    @if ($canManage)
                        <td class="pg-panel__actions-cell">
                            @if ($rate->valid_to === null)
                                <form class="pg-panel__inline-form" method="POST" action="{{ route('polygon.dictionaries.tax-rates.end', ['country' => $country->alpha_code_2, 'rate' => $rate->token]) }}">
                                    @csrf
                                    @method('PUT')
                                    <label class="pg-visually-hidden" for="tax-end-{{ $rate->token }}">{{ text('polygon::panel.dictionaries.valid_to') }}: {{ $rate->type->label() }} {{ $rate->name }}</label>
                                    <input class="pg-panel__date" id="tax-end-{{ $rate->token }}" type="date" name="valid_to" required>
                                    <button class="pg-button pg-button--text" type="submit">{{ text('polygon::panel.dictionaries.end') }}<span class="pg-visually-hidden">: {{ $rate->type->label() }} {{ $rate->name }}</span></button>
                                </form>
                            @endif
                        </td>
                    @endif
                </tr>
            @empty
                <tr><td colspan="6">{{ text('polygon::panel.dictionaries.tax_empty') }}</td></tr>
            @endforelse
        </tbody>
    </table>
</div>
