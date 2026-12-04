{{-- Święta i dni wolne kraju w roku: dodanie dnia wolnego i pobranie świąt z Nager.Date ($canManage), tabela z usunięciem
wpisu ręcznego. $countries, $country: ?Country, $year, $holidays. --}}
@include('polygon::panel.dictionaries.country-filter', ['withYear' => true])

@if ($canManage && $country !== null)
    <div class="pg-panel__forms">
        <form class="pg-card pg-card--outlined" method="POST" action="{{ route('polygon.dictionaries.holidays.store') }}">
            @csrf
            <input type="hidden" name="country" value="{{ $country->alpha_code_2 }}">
            <h2 class="pg-card__title">{{ text('polygon::panel.dictionaries.holiday_add') }}</h2>
            <div class="pg-panel__fields">
                <div class="pg-text-field">
                    <input class="pg-text-field__input" id="holiday-date" type="date" name="date" value="{{ old('date') }}" required placeholder=" ">
                    <label class="pg-text-field__label" for="holiday-date">{{ text('polygon::panel.dictionaries.date') }}</label>
                </div>
                <div class="pg-text-field">
                    <input class="pg-text-field__input" id="holiday-name" name="name" value="{{ old('name') }}" maxlength="255" required placeholder=" ">
                    <label class="pg-text-field__label" for="holiday-name">{{ text('polygon::panel.dictionaries.name') }}</label>
                </div>
            </div>
            <div class="pg-card__footer"><button class="pg-button pg-button--tonal" type="submit">{{ text('polygon::panel.dictionaries.add') }}</button></div>
        </form>
        <form class="pg-card pg-card--filled" method="POST" action="{{ route('polygon.dictionaries.holidays.sync') }}">
            @csrf
            <input type="hidden" name="country" value="{{ $country->alpha_code_2 }}">
            <input type="hidden" name="year" value="{{ $year }}">
            <h2 class="pg-card__title">{{ text('polygon::panel.dictionaries.holidays_sync') }}</h2>
            <p class="pg-card__text">{{ text('polygon::panel.dictionaries.holidays_sync_lead', ['country' => $country->name, 'year' => $year]) }}</p>
            <div class="pg-card__footer"><button class="pg-button" type="submit">{{ text('polygon::panel.dictionaries.sync') }}</button></div>
        </form>
    </div>
@endif

<div class="pg-table-wrap" tabindex="0" role="region" aria-label="{{ text('polygon::panel.dictionaries.tabs.holidays') }}">
    <table class="pg-table">
        <thead>
            <tr>
                <th scope="col">{{ text('polygon::panel.dictionaries.date') }}</th>
                <th scope="col">{{ text('polygon::panel.dictionaries.name') }}</th>
                <th scope="col">{{ text('polygon::panel.dictionaries.source') }}</th>
                @if ($canManage)<th scope="col"><span class="pg-visually-hidden">{{ text('polygon::panel.dictionary_updates.actions') }}</span></th>@endif
            </tr>
        </thead>
        <tbody>
            @forelse ($holidays as $holiday)
                <tr>
                    <th scope="row">{{ local_date($holiday->holiday_date, 'dddd, D MMMM') }}</th>
                    <td>{{ $holiday->name }}</td>
                    <td>{{ $holiday->source->label() }}</td>
                    @if ($canManage)
                        <td class="pg-panel__actions-cell">
                            @if ($holiday->source === \Simplysmart\Polygon\Enums\HolidaySource::Manual)
                                <form method="POST" action="{{ route('polygon.dictionaries.holidays.destroy', ['country' => $country->alpha_code_2, 'holiday' => $holiday->token]) }}">
                                    @csrf
                                    @method('DELETE')
                                    <button class="pg-button pg-button--text" type="submit">{{ text('polygon::panel.dictionaries.remove') }}<span class="pg-visually-hidden">: {{ $holiday->name }}</span></button>
                                </form>
                            @endif
                        </td>
                    @endif
                </tr>
            @empty
                <tr><td colspan="4">{{ text('polygon::panel.dictionaries.holidays_empty') }}</td></tr>
            @endforelse
        </tbody>
    </table>
</div>
