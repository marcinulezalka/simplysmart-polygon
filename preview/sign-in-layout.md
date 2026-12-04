# Layout logowania

- [Logowanie](#sign-in)
- [Ekran z błędem](#error)
- [Elementy](#parts)

Obszar logowania: tło, hasło i jedna karta na środku okna. Użycie: [Layout logowania](../docs/strefy.md#layout-logowania).

<a name="sign-in"></a>
## Logowanie

Bez nazwy ekranu nagłówkiem jest hasło.

```blade preview
<x-polygon::sign-in>
    <x-slot:hero><x-polygon::sign-in.hero lead="Dzień dobry" link="zaczyna się od" accent="porządku na biurku." /></x-slot:hero>
    <x-slot:brand><x-polygon::brand-logo /></x-slot:brand>
    <form onsubmit="return false">
        <x-polygon::sign-in.field id="sign-in-email" name="sign_in_email" type="email" label="Adres e-mail">
            <x-slot:icon>{!! \Simplysmart\Polygon\Icons\LocalIconSets::get('lucide')?->svg('mail') !!}</x-slot:icon>
        </x-polygon::sign-in.field>
        <x-polygon::sign-in.submit>Dalej</x-polygon::sign-in.submit>
    </form>
</x-polygon::sign-in>
```

<a name="error"></a>
## Ekran z błędem

Błąd stoi przy polu: obrys, ikona z prawej i komunikat pod polem.

```blade preview
<x-polygon::sign-in>
    <x-slot:brand><x-polygon::brand-logo /></x-slot:brand>
    <form onsubmit="return false">
        <x-polygon::sign-in.field id="preview-code" name="preview_code" label="Kod z e-maila" value="123456" inputmode="numeric" error="Kod jest nieprawidłowy." />
        <x-polygon::sign-in.submit>Dalej</x-polygon::sign-in.submit>
    </form>
    <div class="pg-sign-in__links">
        <button class="pg-sign-in__link" type="button">Wyślij kod ponownie</button>
        <a class="pg-sign-in__link" href="#error">Zmień adres e-mail</a>
    </div>
</x-polygon::sign-in>
```

<a name="parts"></a>
## Elementy

| Element | Wartość |
| --- | --- |
| Tło | `--md-sys-backdrop`: powierzchnia z miękkimi plamami `primary-container` i `tertiary-container`; w trybach WCAG jednolita |
| Hasło | `display-small`, łącznik `label-large` w kolorze `primary`, domknięcie `headline-small` |
| Znak | tekst `headline-medium`; logo (`<x-polygon::brand-logo>`): `currentColor`, do 3.5rem wysokości |
| Pola | M3 outlined text field (`.pg-text-field`) z etykietą na obrysie i błędem pod polem |
| Przycisk „dalej” | wypełniony, 48 px wysokości, ze strzałką `line-md:arrow-small-right`, która rysuje się co 4 s |
| Odnośniki | przyciski tekstowe M3, cel 40 px wysokości |
| Karta | `surface-container-lowest`; od 600 px na środku, do 30rem szerokości, zaokrąglenie `extra-large`, `level2` |
| Wąski ekran (< 600 px) | karta wypełnia okno, bez zaokrągleń i cienia |
