# Motyw w całości

- [Całość](#overview)
- [Użycie](#usage)

Podstawy i komponenty M3 złożone w jeden ekran. Opis: [Motyw Material Design](../docs/assety.md#motyw-material-design).

<a name="overview"></a>
## Całość

```blade preview
<section class="pg-card">
    <h2 class="pg-card__title">Faktury</h2>
    <p class="pg-card__subtitle">Ostatnio wystawione dokumenty</p>
    <nav class="pg-tabs" aria-label="Widoki"><a class="pg-tabs__tab" href="#overview" aria-current="page">Wszystkie</a><a class="pg-tabs__tab" href="#overview">Zaległe</a></nav>
    <div class="pg-table-wrap" tabindex="0" role="region" aria-label="Faktury">
        <table class="pg-table">
            <thead><tr><th scope="col">Numer</th><th scope="col">Kontrahent</th><th scope="col">Stan</th></tr></thead>
            <tbody>
                <tr><td>FV/1</td><td>Sklep A</td><td><span class="pg-badge pg-badge--success">Opłacona</span></td></tr>
                <tr><td>FV/2</td><td>Sklep B</td><td><span class="pg-badge pg-badge--warning">Oczekuje</span></td></tr>
                <tr><td>FV/3</td><td>Sklep C</td><td><span class="pg-badge pg-badge--danger">Odrzucona</span></td></tr>
            </tbody>
        </table>
    </div>
    <div class="pg-card__item">
        <div class="pg-text-field">
            <input class="pg-text-field__input" id="note" placeholder=" " aria-describedby="note-hint">
            <label class="pg-text-field__label" for="note">Notatka</label>
            <p class="pg-text-field__supporting" id="note-hint">Widoczna na fakturze.</p>
        </div>
        <label class="pg-check"><input class="pg-switch" type="checkbox" role="switch" checked>Wyślij e-mailem</label>
    </div>
    <div class="pg-card__footer">
        <button class="pg-button pg-button--text" type="button">Anuluj</button>
        <button class="pg-button pg-button--tonal" type="button">{!! \Simplysmart\Polygon\Icons\LocalIconSets::get('lucide')?->svg('copy', ['class' => 'pg-icon', 'aria-hidden' => 'true']) !!}Duplikuj</button>
        <button class="pg-button" type="button">{!! \Simplysmart\Polygon\Icons\LocalIconSets::get('lucide')?->svg('save', ['class' => 'pg-icon', 'aria-hidden' => 'true']) !!}Zapisz</button>
    </div>
</section>
<div class="pg-toasts pg-toasts--static">
    <div class="pg-toast pg-toast--status" role="status"><div class="pg-toast__body">Zapisano zmiany.</div><button class="pg-toast__close" type="button" aria-label="Zamknij">×</button></div>
</div>
```

<a name="usage"></a>
## Użycie

Widok ładuje komponenty M3 polygonu i tokeny (z krojem Roboto Flex), a `<body>` dostaje klasę `pg-body` (tło, krój, obrys fokusu, ograniczony ruch):

```blade
@packageAssets('polygon', \Simplysmart\Polygon\Theme\ThemeAssets::ENTRIES)
```
