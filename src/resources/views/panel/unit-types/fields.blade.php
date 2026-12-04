{{-- Pola typu jednostki (dodanie i zmiana na ekranie „Typy jednostek”): nazwa, prefiks numeru, ikona (radio z podglądem)
i znaczniki. Po błędzie walidacji wartości wracają tylko do formularza, który go wysłał ($form — `new` albo token typu).
$type: ?Models\OrganizationUnitType, $icons: list<string>, $form. --}}
@php($own = old('_form') === $form)
@php($id = 'unit-type-' . $form)
<input type="hidden" name="_form" value="{{ $form }}">
<div class="pg-panel__fields pg-panel__fields--row">
    <div @class(['pg-text-field', 'pg-text-field--invalid' => $own && $errors->has('name')])>
        <input class="pg-text-field__input" id="{{ $id }}-name" name="name" value="{{ $own ? old('name') : $type?->name }}" required maxlength="255" autocomplete="off" placeholder=" ">
        <label class="pg-text-field__label" for="{{ $id }}-name">{{ text('polygon::panel.unit_types.fields.name') }}</label>
    </div>
    <div @class(['pg-text-field', 'pg-text-field--invalid' => $own && $errors->has('number_prefix')])>
        <input class="pg-text-field__input" id="{{ $id }}-prefix" name="number_prefix" value="{{ $own ? old('number_prefix') : $type?->number_prefix }}" maxlength="{{ \Simplysmart\Polygon\Models\OrganizationUnitType::PREFIX_MAX_LENGTH }}" autocomplete="off" placeholder=" " aria-describedby="{{ $id }}-prefix-hint">
        <label class="pg-text-field__label" for="{{ $id }}-prefix">{{ text('polygon::panel.unit_types.fields.number_prefix') }}</label>
        <p class="pg-text-field__supporting" id="{{ $id }}-prefix-hint">{{ text('polygon::panel.unit_types.prefix_hint') }}</p>
    </div>
</div>
@php($selectedIcon = $own ? old('icon') : ($type?->iconName() ?? $icons[0]))
<fieldset class="pg-panel__icon-choice">
    <legend>{{ text('polygon::panel.unit_types.fields.icon') }}</legend>
    @foreach ($icons as $icon)
        <label title="{{ text('polygon::panel.unit_types.icons.' . $icon) }}">
            <input type="radio" name="icon" value="{{ $icon }}" @checked($selectedIcon === $icon)>
            <span><x-polygon::icon :name="$icon" /><span class="pg-visually-hidden">{{ text('polygon::panel.unit_types.icons.' . $icon) }}</span></span>
        </label>
    @endforeach
</fieldset>
<div class="pg-panel__checks">
    <label class="pg-check"><input class="pg-checkbox" type="checkbox" name="is_internal" value="1" @checked($own ? old('is_internal') : $type?->is_internal)>{{ text('polygon::panel.unit_types.fields.is_internal') }}</label>
    <label class="pg-check"><input class="pg-checkbox" type="checkbox" name="is_public" value="1" @checked($own ? old('is_public') : ($type?->is_public ?? true))>{{ text('polygon::panel.unit_types.fields.is_public') }}</label>
</div>
