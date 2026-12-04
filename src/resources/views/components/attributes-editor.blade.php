{{-- Pola dodatkowe sekcji rekordu (Attributes\CustomAttributes, `json_attributes.custom.<sekcja>`) w M3: wiersze grupa, nazwa
i wartość (pola `custom_attributes[<sekcja>][i][…]`) z „Usuń” i „Dodaj pole” (resources/js/attributes-editor.js,
[data-pg-attributes]; nowy wiersz z <template>, numeracja po każdej zmianie). Bez JS: zapisane wiersze i jeden pusty na nowe
pole, a wiersz z pustą nazwą nie jest zapisywany. Ukryte puste pole sekcji sprawia, że formularz zawsze ją niesie (także
pustą — usunięcie wszystkich pól). Z `readonly` — sam podgląd (lista „grupa · nazwa — wartość”). Bez znacznika <form>.
Props: $items: list<Attributes\CustomAttribute>, $section (klucz sekcji), $readonly. --}}
@props(['items' => [], 'section' => \Simplysmart\Polygon\Attributes\CustomAttributes::DEFAULT_SECTION, 'readonly' => false])
@php
    $field = \Simplysmart\Polygon\Attributes\CustomAttributes::FIELD . '[' . $section . ']';
    $idPrefix = 'custom-attributes-' . $section;
    $old = old(\Simplysmart\Polygon\Attributes\CustomAttributes::FIELD . '.' . $section);
    $rows = is_array($old) ? \Simplysmart\Polygon\Attributes\CustomAttributes::fromRows($old) : $items;
@endphp
@if ($readonly)
    @if ($items === [])
        <p class="pg-attributes__empty">{{ text('polygon::forms.attributes.empty') }}</p>
    @else
        <dl class="pg-attributes__preview">
            @foreach ($items as $item)
                <div class="pg-attributes__preview-row">
                    <dt>@if ($item->group !== null)<span class="pg-attributes__group">{{ $item->group }} · </span>@endif{{ $item->name }}</dt>
                    <dd>{{ $item->value ?? '—' }}</dd>
                </div>
            @endforeach
        </dl>
    @endif
@else
    <div {{ $attributes->class(['pg-attributes']) }} data-pg-attributes data-pg-attributes-field="{{ $field }}" data-pg-attributes-id="{{ $idPrefix }}">
        <input type="hidden" name="{{ $field }}" value="">
        <ol class="pg-attributes__list" data-pg-attributes-list>
            @foreach ([...$rows, null] as $index => $attribute)
                @include('polygon::components.attributes-editor.row', ['index' => $index, 'attribute' => $attribute])
            @endforeach
        </ol>
        <template data-pg-attributes-template>
            @include('polygon::components.attributes-editor.row', ['index' => '__INDEX__', 'attribute' => null])
        </template>
        <p class="pg-attributes__add">
            <button class="pg-button pg-button--text" type="button" hidden data-pg-attributes-add><x-polygon::icon name="add" />{{ text('polygon::forms.attributes.add') }}</button>
        </p>
    </div>
@endif
