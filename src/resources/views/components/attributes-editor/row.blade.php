{{-- Wiersz <x-polygon::attributes-editor>: grupa, nazwa, wartość i „Usuń” (ze skryptem). $index: int|string (numer wiersza
albo `__INDEX__` w szablonie), $attribute: ?Attributes\CustomAttribute; $field i $idPrefix z edytora. --}}
@php($rowId = $idPrefix . '-' . $index)
<li class="pg-attributes__row" data-pg-attributes-row>
    @foreach (['group' => \Simplysmart\Polygon\Attributes\CustomAttributes::NAME_MAX, 'name' => \Simplysmart\Polygon\Attributes\CustomAttributes::NAME_MAX, 'value' => \Simplysmart\Polygon\Attributes\CustomAttributes::VALUE_MAX] as $part => $max)
        <div class="pg-text-field pg-attributes__field pg-attributes__field--{{ $part }}">
            <input class="pg-text-field__input" id="{{ $rowId }}-{{ $part }}" name="{{ $field }}[{{ $index }}][{{ $part }}]" value="{{ $attribute?->{$part} }}" maxlength="{{ $max }}" autocomplete="off" placeholder=" " data-pg-attributes-part="{{ $part }}">
            <label class="pg-text-field__label" for="{{ $rowId }}-{{ $part }}">{{ text('polygon::forms.attributes.' . $part) }}</label>
        </div>
    @endforeach
    <button class="pg-icon-button pg-attributes__remove" type="button" title="{{ text('polygon::forms.attributes.remove') }}" aria-label="{{ text('polygon::forms.attributes.remove') }}" hidden data-pg-attributes-remove><x-polygon::icon name="delete" /></button>
</li>
