{{-- Wybór kraju (aktywne kraje słownika) dla świąt i stawek VAT; $withYear — także rok. --}}
<form class="pg-panel__filters" method="GET">
    <div class="pg-text-field pg-panel__filter-field">
        <select class="pg-text-field__input" id="filter-country" name="country">
            @foreach ($countries as $option)
                <option value="{{ $option->alpha_code_2 }}" @selected($country?->id === $option->id)>{{ $option->name }}</option>
            @endforeach
        </select>
        <label class="pg-text-field__label" for="filter-country">{{ text('polygon::panel.dictionaries.country') }}</label>
    </div>
    @if ($withYear ?? false)
        <div class="pg-text-field pg-panel__year">
            <input class="pg-text-field__input" id="holidays-year" type="number" name="year" value="{{ $year }}" min="1901" max="2199" placeholder=" ">
            <label class="pg-text-field__label" for="holidays-year">{{ text('polygon::panel.dictionaries.year') }}</label>
        </div>
    @endif
    <button class="pg-button pg-button--tonal" type="submit">{{ text('polygon::panel.dictionaries.filter') }}</button>
</form>
