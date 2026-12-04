{{-- Jednostki miar kraju (Queries\Dictionaries\MeasureUnits, kolejność słownika): symbol, nazwa w języku interfejsu, rodzaj,
kod UN/ECE Recommendation 20 i stan; tylko podgląd. $countries, $country: ?Country, $units: Collection<int, MeasureUnit>. --}}
@php($unitColumn = static fn (string $column): string => text_data(\Simplysmart\Polygon\Models\Dictionaries\MeasureUnit::class, $column))
@include('polygon::panel.dictionaries.country-filter')

<p class="pg-panel__lead">{{ text('polygon::panel.dictionaries.units_lead') }}</p>

<div class="pg-table-wrap" tabindex="0" role="region" aria-label="{{ text('polygon::panel.dictionaries.tabs.measure-units') }}">
    <table class="pg-table">
        <thead>
            <tr>
                <th scope="col">{{ $unitColumn('code') }}</th>
                <th scope="col">{{ $unitColumn('name') }}</th>
                <th scope="col">{{ $unitColumn('kind') }}</th>
                <th scope="col">{{ $unitColumn('unece_code') }}</th>
                <th scope="col">{{ text('polygon::panel.dictionaries.state') }}</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($units as $unit)
                <tr>
                    <th scope="row">{{ $unit->code }}</th>
                    <td>{{ $unit->translatedName() }}</td>
                    <td>{{ $unit->kind->label() }}</td>
                    <td>{{ $unit->unece_code ?? '—' }}</td>
                    <td><span @class(['pg-badge', 'pg-badge--success' => $unit->is_active])>{{ $unit->is_active ? text('polygon::panel.dictionaries.active') : text('polygon::panel.dictionaries.inactive') }}</span></td>
                </tr>
            @empty
                <tr><td colspan="5">{{ text('polygon::panel.dictionaries.units_empty') }}</td></tr>
            @endforelse
        </tbody>
    </table>
</div>
