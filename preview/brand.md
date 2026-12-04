# Marka

- [Logotyp](#logo)
- [Zasady użycia](#rules)
- [Pliki](#files)

Źródła marki polygonu leżą w `src/resources/brand/` (zasady i pełna lista plików: `src/resources/brand/README.md`).

<a name="logo"></a>
## Logotyp

Logotyp „polygon” (`<x-polygon::brand-logo>`): SVG osadzony inline z `fill="currentColor"`, więc przyjmuje kolor
tekstu i sam przełącza się w motywie ciemnym — bez PNG i bez zależności od motywu. Domyślna wysokość to wysokość
linii tekstu (`height:1em`); atrybuty na komponencie ją nadpisują.

```blade preview
<div class="pg-demo">
    <div style="padding:1.5rem 2rem;border-radius:var(--md-sys-shape-corner-large);background:#ffffff;color:#000000;"><x-polygon::brand-logo style="height:2rem;width:auto" /></div>
    <div style="padding:1.5rem 2rem;border-radius:var(--md-sys-shape-corner-large);background:#000000;color:#ffffff;"><x-polygon::brand-logo style="height:2rem;width:auto" /></div>
</div>
```

Użycie w ekranach logowania strefy `polygon` (slot `brand` layoutu logowania): [Layout logowania](sign-in-layout.md#sign-in).

<a name="rules"></a>
## Zasady użycia

- Na stronie — SVG osadzony inline (`<x-polygon::brand-logo>`), nie `<img>`.
- PNG tylko tam, gdzie SVG nie działa (maile, dokumenty) — polygon na razie nie ma takiej wersji, więc te miejsca
  zostają przy nazwie aplikacji tekstem.
- Wokół logo zostaw wolne pole co najmniej wysokości kropki nad „i”.
- Nie rozciągaj, nie obracaj i nie zmieniaj proporcji logo.

<a name="files"></a>
## Pliki

| Plik | Do czego |
| --- | --- |
| `logo/polygon.svg` | wzorzec logotypu, `currentColor` — źródło `<x-polygon::brand-logo>` |
| `logo/polygon-on-light.svg` | czarny, na jasne tło — poza CSS (np. eksport płaski) |
| `logo/polygon-on-dark.svg` | biały, na ciemne tło — poza CSS |
