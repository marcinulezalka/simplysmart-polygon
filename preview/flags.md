# Flagi

- [Przy nazwie](#name)
- [Rozmiary](#sizes)
- [Dostępność](#accessibility)
- [Zasady](#rules)

`<x-polygon::flag code="…">` to flaga kraju albo języka (kod `flag_icon` słowników, np. `pl`, `gb-eng`) jako obrazek
4:3. Pliki SVG flag-icons (MIT) są hostowane w paczce i serwowane trasą `polygon.flags.show` (`/polygon/flagi/{kod}.svg`)
z długim cache; kod spoza zestawu dostaje neutralną flagę.

<a name="name"></a>
## Przy nazwie

Flaga stoi przed nazwą kraju albo języka, z odstępem i cienkim obrysem, który oddziela białe pola flagi od tła.

```blade preview
<div class="pg-demo">
    <span><x-polygon::flag code="pl" />Polska</span>
    <span><x-polygon::flag code="de" />Niemcy</span>
    <span><x-polygon::flag code="gb-eng" />Anglia</span>
    <span><x-polygon::flag code="jp" />Japonia</span>
    <span><x-polygon::flag code="zz" />Kod spoza zestawu</span>
</div>
```

<a name="sizes"></a>
## Rozmiary

Szerokość w pikselach daje `size` (domyślnie 20); wysokość to ¾ szerokości.

```blade preview
<div class="pg-demo">
    <x-polygon::flag code="pl" :size="16" label="Polska, 16 px" />
    <x-polygon::flag code="pl" label="Polska, 20 px" />
    <x-polygon::flag code="pl" :size="32" label="Polska, 32 px" />
    <x-polygon::flag code="pl" :size="48" label="Polska, 48 px" />
</div>
```

<a name="accessibility"></a>
## Dostępność

- Flaga obok nazwy jest dekoracyjna (pusty `alt`) — czytnik czyta samą nazwę.
- Flaga bez nazwy dostaje opis w `label` (np. „Polska”). Sama flaga nigdy nie jest jedyną informacją: kolor i wzór
  nie zastępują nazwy.
- Obrazek ma stałe wymiary (`width`, `height`), więc nie przesuwa układu po wczytaniu; `loading="lazy"`.

<a name="rules"></a>
## Zasady

- Kod flagi bierz ze słownika (`flag_icon` kraju albo języka), nie z nazwy kraju.
- Bez kodu komponent nic nie rysuje — waluty i wpisy bez flagi zostają bez obrazka.
