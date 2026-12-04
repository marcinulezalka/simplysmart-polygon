# Przyciski

- [Warianty](#variants)
- [Z ikoną](#icon-buttons)
- [Przycisk pływający](#fab)
- [Przyciski segmentowe](#segmented)
- [Nieaktywny](#disabled)
- [Pełna szerokość](#block)

Przyciski M3: wysokość 40 px, kształt pigułki, cel dotyku 48 × 48 px (WCAG 2.5.8). Jedna akcja wypełniona na ekran; reszta tonalna, z obrysem albo tekstowa. Ikona przed etykietą, „dalej” po niej.

<a name="variants"></a>
## Warianty

```blade preview
<div class="pg-demo">
    <button class="pg-button" type="button">{!! \Simplysmart\Polygon\Icons\LocalIconSets::get('lucide')?->svg('save', ['class' => 'pg-icon', 'aria-hidden' => 'true']) !!}Zapisz</button>
    <button class="pg-button pg-button--tonal" type="button">{!! \Simplysmart\Polygon\Icons\LocalIconSets::get('lucide')?->svg('copy', ['class' => 'pg-icon', 'aria-hidden' => 'true']) !!}Duplikuj</button>
    <button class="pg-button pg-button--outlined" type="button">{!! \Simplysmart\Polygon\Icons\LocalIconSets::get('lucide')?->svg('x', ['class' => 'pg-icon', 'aria-hidden' => 'true']) !!}Anuluj</button>
    <button class="pg-button pg-button--text" type="button">Więcej</button>
    <button class="pg-button pg-button--elevated" type="button">{!! \Simplysmart\Polygon\Icons\LocalIconSets::get('lucide')?->svg('download', ['class' => 'pg-icon', 'aria-hidden' => 'true']) !!}Pobierz</button>
    <button class="pg-button pg-button--danger" type="button">{!! \Simplysmart\Polygon\Icons\LocalIconSets::get('lucide')?->svg('trash-2', ['class' => 'pg-icon', 'aria-hidden' => 'true']) !!}Usuń</button>
</div>
```

<a name="icon-buttons"></a>
## Z ikoną

Zawsze z nazwą dla czytnika ekranu (`aria-label`); przełącznik ma `aria-pressed`.

```blade preview
<div class="pg-demo">
    <button class="pg-icon-button" type="button" aria-label="Ustawienia">{!! \Simplysmart\Polygon\Icons\LocalIconSets::get('lucide')?->svg('settings', ['class' => 'pg-icon', 'aria-hidden' => 'true']) !!}</button>
    <button class="pg-icon-button pg-icon-button--filled" type="button" aria-label="Dodaj">{!! \Simplysmart\Polygon\Icons\LocalIconSets::get('lucide')?->svg('plus', ['class' => 'pg-icon', 'aria-hidden' => 'true']) !!}</button>
    <button class="pg-icon-button pg-icon-button--tonal" type="button" aria-label="Edytuj">{!! \Simplysmart\Polygon\Icons\LocalIconSets::get('lucide')?->svg('pencil', ['class' => 'pg-icon', 'aria-hidden' => 'true']) !!}</button>
    <button class="pg-icon-button pg-icon-button--outlined" type="button" aria-label="Udostępnij">{!! \Simplysmart\Polygon\Icons\LocalIconSets::get('lucide')?->svg('share-2', ['class' => 'pg-icon', 'aria-hidden' => 'true']) !!}</button>
    <button class="pg-icon-button" type="button" aria-label="Ulubione" aria-pressed="true">{!! \Simplysmart\Polygon\Icons\LocalIconSets::get('lucide')?->svg('star', ['class' => 'pg-icon', 'aria-hidden' => 'true']) !!}</button>
</div>
```

<a name="fab"></a>
## Przycisk pływający

Główna akcja ekranu (FAB), także z etykietą (extended FAB).

```blade preview
<div class="pg-demo">
    <button class="pg-fab" type="button" aria-label="Nowa faktura">{!! \Simplysmart\Polygon\Icons\LocalIconSets::get('lucide')?->svg('plus', ['class' => 'pg-icon', 'aria-hidden' => 'true']) !!}</button>
    <button class="pg-fab" type="button">{!! \Simplysmart\Polygon\Icons\LocalIconSets::get('lucide')?->svg('plus', ['class' => 'pg-icon', 'aria-hidden' => 'true']) !!}Nowa faktura</button>
</div>
```

<a name="segmented"></a>
## Przyciski segmentowe

Wybór jednej z kilku opcji: grupa radiowa, strzałki zmieniają wybór; zaznaczona opcja ma znacznik, nie tylko kolor.

```blade preview
<fieldset class="pg-segmented">
    <legend class="pg-visually-hidden">Okres</legend>
    @foreach (['Dzień', 'Tydzień', 'Miesiąc'] as $index => $label)
        <label class="pg-segmented__option"><input type="radio" name="period" value="{{ $index }}" @checked($index === 1)><span class="pg-segmented__label">{!! \Simplysmart\Polygon\Icons\LocalIconSets::get('lucide')?->svg('check', ['class' => 'pg-segmented__check', 'aria-hidden' => 'true']) !!}{{ $label }}</span></label>
    @endforeach
</fieldset>
```

<a name="disabled"></a>
## Nieaktywny

```blade preview
<div class="pg-demo">
    <button class="pg-button" type="button" disabled>{!! \Simplysmart\Polygon\Icons\LocalIconSets::get('lucide')?->svg('save', ['class' => 'pg-icon', 'aria-hidden' => 'true']) !!}Zapisz</button>
    <button class="pg-button pg-button--outlined" type="button" disabled>Anuluj</button>
</div>
```

<a name="block"></a>
## Pełna szerokość

Tylko w formularzach logowania i na wąskim ekranie.

```blade preview
<button class="pg-button pg-button--block" type="button">Dalej{!! \Simplysmart\Polygon\Icons\LocalIconSets::get('lucide')?->svg('arrow-right', ['class' => 'pg-icon', 'aria-hidden' => 'true']) !!}</button>
```
