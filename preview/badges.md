# Odznaki i chipy

- [Odznaki stanu](#kinds)
- [Licznik](#count)
- [Chipy](#chips)

Stan zawsze z tekstem, nie samym kolorem (WCAG 1.4.1).

<a name="kinds"></a>
## Odznaki stanu

```blade preview
<div class="pg-demo">
    <span class="pg-badge">Szkic</span>
    <span class="pg-badge pg-badge--info">Nowe</span>
    <span class="pg-badge pg-badge--success">{!! \Simplysmart\Polygon\Icons\LocalIconSets::get('lucide')?->svg('check', ['class' => 'pg-icon', 'aria-hidden' => 'true']) !!}Opłacona</span>
    <span class="pg-badge pg-badge--warning">Oczekuje</span>
    <span class="pg-badge pg-badge--danger">Odrzucona</span>
</div>
```

<a name="count"></a>
## Licznik

M3 badge: liczba na ikonie albo przy etykiecie; czytnik ekranu dostaje pełną nazwę.

```blade preview
<span class="pg-badge pg-badge--count" aria-label="3 nowe powiadomienia">3</span>
```

<a name="chips"></a>
## Chipy

Asystujący (akcja) i filtrujący (`aria-pressed`, zaznaczony ma ikonę).

```blade preview
<div class="pg-chip-set">
    <button class="pg-chip" type="button">{!! \Simplysmart\Polygon\Icons\LocalIconSets::get('lucide')?->svg('calendar', ['class' => 'pg-icon', 'aria-hidden' => 'true']) !!}Dodaj do kalendarza</button>
    <button class="pg-chip" type="button" aria-pressed="true">{!! \Simplysmart\Polygon\Icons\LocalIconSets::get('lucide')?->svg('check', ['class' => 'pg-icon', 'aria-hidden' => 'true']) !!}Opłacone</button>
    <button class="pg-chip" type="button" aria-pressed="false">Nieopłacone</button>
</div>
```
