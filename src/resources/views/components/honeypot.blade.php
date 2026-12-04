{{-- Pola pułapki formularza (Security\Honeypot\FormHoneypot), gdy `polygon.honeypot.forms` jest włączone: ukryte pole dla botów
i zaszyfrowany czas wyświetlenia formularza. Bez stylów inline (CSP): pole ukrywa atrybut hidden, a aria-hidden i tabindex
trzymają je z dala od czytnika ekranu i klawiatury. Formularz logowania strefy z własnym widokiem dodaje `<x-polygon::honeypot />`. --}}
@inject('formHoneypot', \Simplysmart\Polygon\Security\Honeypot\FormHoneypot::class)
@if ($formHoneypot->isEnabled())
    <div hidden aria-hidden="true">
        <label for="{{ $formHoneypot::TRAP_FIELD }}">{{ text('sign_in.honeypot_field') }}</label>
        <input id="{{ $formHoneypot::TRAP_FIELD }}" name="{{ $formHoneypot::TRAP_FIELD }}" type="text" tabindex="-1" autocomplete="off">
    </div>
    <input type="hidden" name="{{ $formHoneypot::TIMESTAMP_FIELD }}" value="{{ $formHoneypot->token() }}">
@endif
