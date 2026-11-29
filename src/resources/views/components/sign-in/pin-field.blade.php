{{-- Pole PIN-u z klawiaturą numeryczną (<x-polygon::pinpad>, docs/strefy.md → „Klawiatura numeryczna PIN-u”): na bazie
components.sign-in.field, z przyciskiem z prawej, który pokazuje i chowa klawisze pod polem (tylko z JS — resources/js/sign-in.js
woła initPinpad() z resources/js/pinpad.js). Przycisk formularza ukrywany przy otwartej klawiaturze: components.sign-in.submit
(data-pg-pinpad-submit). Props: $id, $name, $label; atrybuty przechodzą na pole. --}}
@props(['id', 'name', 'label'])
@pushOnce('head')
    @packageAssets('polygon', \Simplysmart\Polygon\Pinpad\PinpadAssets::ENTRIES)
    @packageAssets('polygon', ['resources/js/sign-in.js'])
@endPushOnce
<div data-pg-pinpad>
    <x-polygon::sign-in.field :id="$id" :name="$name" :label="$label" type="password" inputmode="numeric" pattern="[0-9]*" {{ $attributes }}>
        <button class="pg-sign-in__action" type="button" aria-expanded="false" aria-controls="{{ $id }}-pinpad" aria-label="{{ text('polygon::pinpad.toggle') }}" title="{{ text('polygon::pinpad.toggle') }}" data-pg-pinpad-toggle hidden>
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" focusable="false" aria-hidden="true"><rect x="3" y="4" width="18" height="16" rx="2" /><path d="M7 9h.01M12 9h.01M17 9h.01M7 13h.01M12 13h.01M17 13h.01M7 17h6" /></svg>
        </button>
    </x-polygon::sign-in.field>
    <x-polygon::pinpad :id="$id . '-pinpad'" />
</div>
