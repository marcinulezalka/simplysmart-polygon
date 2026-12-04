# Karty

- [Rodzaje](#kinds)
- [Karta z akcjami](#actions)
- [Karta w karcie](#nested)

Karty M3: uniesiona (domyślna), wypełniona i z obrysem; zaokrąglenie `medium`. Karta ustawia `--pg-field-surface`, więc etykiety pól w niej przecinają obrys w jej kolorze.

<a name="kinds"></a>
## Rodzaje

```blade preview
<div class="pg-demo">
    <section class="pg-card"><h2 class="pg-card__title">Uniesiona</h2><p class="pg-card__text">level1</p></section>
    <section class="pg-card pg-card--filled"><h2 class="pg-card__title">Wypełniona</h2><p class="pg-card__text">surface-container-highest</p></section>
    <section class="pg-card pg-card--outlined"><h2 class="pg-card__title">Z obrysem</h2><p class="pg-card__text">outline-variant</p></section>
</div>
```

<a name="actions"></a>
## Karta z akcjami

```blade preview
<section class="pg-card">
    <h2 class="pg-card__title">Faktura FV/12</h2>
    <p class="pg-card__subtitle">Sklep A</p>
    <p class="pg-card__text">Termin płatności mija za 3 dni.</p>
    <div class="pg-card__footer">
        <button class="pg-button pg-button--text" type="button">Szczegóły</button>
        <button class="pg-button" type="button">{!! \Simplysmart\Polygon\Icons\LocalIconSets::get('lucide')?->svg('send', ['class' => 'pg-icon', 'aria-hidden' => 'true']) !!}Wyślij</button>
    </div>
</section>
```

<a name="nested"></a>
## Karta w karcie

```blade preview
<section class="pg-card">
    <h2 class="pg-card__title">Lista</h2>
    <div class="pg-card__item">Pierwsza pozycja</div>
    <div class="pg-card__item">Druga pozycja</div>
</section>
```
