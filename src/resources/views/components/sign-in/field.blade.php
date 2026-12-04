{{-- Pole formularza logowania jako M3 outlined text field (`.pg-text-field`, resources/scss/polygon/components.scss): pole, etykieta
unosząca się na obrys, opcjonalna ikona z lewej (slot `icon`) i przycisk z prawej (slot domyślny, np. klawiatura PIN-u). Błąd
walidacji pola $name: obrys i etykieta w kolorze błędu, komunikat z ikoną pod polem powiązany przez `aria-describedby` (WCAG 3.3.1).
Props: $id, $name, $label, $error (komunikat zamiast szukanego w $errors); pozostałe atrybuty przechodzą na <input>. --}}
@props(['id', 'name', 'label', 'error' => null])
@php($fieldError = $error ?? ($errors ?? new \Illuminate\Support\ViewErrorBag())->first($name))
<div @class(['pg-sign-in__field', 'pg-text-field', 'pg-text-field--leading' => isset($icon), 'pg-text-field--trailing' => $slot->isNotEmpty(), 'pg-text-field--invalid' => $fieldError !== ''])>
    @isset($icon)
        <span class="pg-text-field__leading" aria-hidden="true">{{ $icon }}</span>
    @endisset
    <input {{ $attributes->class(['pg-text-field__input'])->merge(['type' => 'text', 'id' => $id, 'name' => $name, 'placeholder' => ' ', ...($fieldError !== '' ? ['aria-invalid' => 'true', 'aria-describedby' => $id . '-error'] : [])]) }}>
    <label class="pg-text-field__label" for="{{ $id }}">{{ $label }}</label>
    @if ($slot->isNotEmpty())
        <span class="pg-text-field__trailing">{{ $slot }}</span>
    @endif
    @if ($fieldError !== '')
        <p class="pg-text-field__error" id="{{ $id }}-error" role="alert"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" focusable="false" aria-hidden="true"><circle cx="12" cy="12" r="10" /><path d="M12 8v4m0 4h.01" /></svg>{{ $fieldError }}</p>
    @endif
</div>
