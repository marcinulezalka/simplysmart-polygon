# Formularze

- [Pole tekstowe](#field)
- [Ikony i podpowiedź](#icons)
- [Błąd](#error)
- [Lista wyboru](#select)
- [Checkbox, radio i przełącznik](#choice)

Pola M3 z obrysem (outlined text field): etykieta w polu unosi się na obrys przy fokusie i z wartością. Etykieta jest zawsze (`<label for>`), podpowiedź i błąd są powiązane z polem przez `aria-describedby` (WCAG 1.3.1, 3.3.1, 3.3.2). Pole potrzebuje atrybutu `placeholder` (choćby `" "`).

<a name="field"></a>
## Pole tekstowe

```blade preview
<div class="pg-text-field">
    <input class="pg-text-field__input" id="name" placeholder=" " aria-describedby="name-hint">
    <label class="pg-text-field__label" for="name">Nazwa</label>
    <p class="pg-text-field__supporting" id="name-hint">Widoczna na fakturze.</p>
</div>
```

<a name="icons"></a>
## Ikony i podpowiedź

```blade preview
<div class="pg-text-field pg-text-field--leading pg-text-field--trailing">
    <span class="pg-text-field__leading" aria-hidden="true">{!! \Simplysmart\Polygon\Icons\LocalIconSets::get('lucide')?->svg('search', ['class' => 'pg-icon', 'aria-hidden' => 'true']) !!}</span>
    <input class="pg-text-field__input" id="search" type="search" placeholder="np. FV/2026/12">
    <label class="pg-text-field__label" for="search">Szukaj faktury</label>
    <span class="pg-text-field__trailing"><button type="button" aria-label="Wyczyść">{!! \Simplysmart\Polygon\Icons\LocalIconSets::get('lucide')?->svg('x', ['class' => 'pg-icon', 'aria-hidden' => 'true']) !!}</button></span>
</div>
```

<a name="error"></a>
## Błąd

Obrys i etykieta w kolorze błędu, komunikat z ikoną — nie sam kolor.

```blade preview
<div class="pg-text-field pg-text-field--invalid">
    <input class="pg-text-field__input" id="email" type="email" value="anna@" placeholder=" " aria-invalid="true" aria-describedby="email-error">
    <label class="pg-text-field__label" for="email">E-mail</label>
    <p class="pg-text-field__error" id="email-error"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><circle cx="12" cy="12" r="10" /><path d="M12 8v4m0 4h.01" /></svg>Podaj poprawny adres e-mail.</p>
</div>
```

<a name="select"></a>
## Lista wyboru

```blade preview
<div class="pg-text-field">
    <select class="pg-text-field__input" id="country"><option>Polska</option><option>Niemcy</option></select>
    <label class="pg-text-field__label" for="country">Kraj</label>
</div>
```

<a name="choice"></a>
## Checkbox, radio i przełącznik

Cała etykieta jest celem kliknięcia. Przełącznik to checkbox z `role="switch"`, włączony ma znacznik.

```blade preview
<label class="pg-check"><input class="pg-checkbox" type="checkbox" checked>Wyślij kopię</label>
<label class="pg-check"><input class="pg-checkbox" type="checkbox">Zapisz jako szkic</label>
<fieldset style="border: 0; margin: 0; padding: 0">
    <legend class="pg-title-small">Płatność</legend>
    <label class="pg-check"><input class="pg-radio" type="radio" name="pay" checked>Przelew</label>
    <label class="pg-check"><input class="pg-radio" type="radio" name="pay">Gotówka</label>
</fieldset>
<label class="pg-check"><input class="pg-switch" type="checkbox" role="switch" checked>Powiadomienia e-mail</label>
```
