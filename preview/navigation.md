# Nawigacja

- [Górny pasek](#top-app-bar)
- [Zakładki](#tabs)
- [Szuflada nawigacji](#drawer)
- [Nawigacja dolna](#bar)
- [Który komponent](#which)

Komponenty nawigacji M3. Bieżąca pozycja ma `aria-current` i wskaźnik — nie sam kolor. Pasek z samych ikon: [Pasek nawigacji](sidebar-nav-icon.md).

<a name="top-app-bar"></a>
## Górny pasek

Tytuł ekranu i akcje; przyklejony u góry, po przewinięciu dostaje tło `surface-container` (`.is-scrolled`).

```blade preview
<header class="pg-top-app-bar">
    <button class="pg-icon-button" type="button" aria-label="Menu">{!! \Simplysmart\Polygon\Icons\LocalIconSets::get('lucide')?->svg('menu', ['class' => 'pg-icon', 'aria-hidden' => 'true']) !!}</button>
    <h1 class="pg-top-app-bar__title">Faktury</h1>
    <div class="pg-top-app-bar__actions">
        <button class="pg-icon-button" type="button" aria-label="Szukaj">{!! \Simplysmart\Polygon\Icons\LocalIconSets::get('lucide')?->svg('search', ['class' => 'pg-icon', 'aria-hidden' => 'true']) !!}</button>
        <button class="pg-icon-button" type="button" aria-label="Powiadomienia">{!! \Simplysmart\Polygon\Icons\LocalIconSets::get('lucide')?->svg('bell', ['class' => 'pg-icon', 'aria-hidden' => 'true']) !!}</button>
    </div>
</header>
```

<a name="tabs"></a>
## Zakładki

Odnośniki z `aria-current` albo zakładki ARIA (`role="tab"`, `aria-selected`) — wskaźnik pod etykietą.

```blade preview
<nav class="pg-tabs" aria-label="Widoki">
    <a class="pg-tabs__tab" href="#tabs" aria-current="page">Wszystkie</a>
    <a class="pg-tabs__tab" href="#tabs">Opłacone</a>
    <a class="pg-tabs__tab" href="#tabs">Zaległe</a>
</nav>
```

<a name="drawer"></a>
## Szuflada nawigacji

Lista miejsc z nagłówkami grup; bieżące na `secondary-container`. Od 840 px stała obok treści, węższy ekran — szuflada modalna z tłem przyciemniającym (spis dokumentacji).

```blade preview
<nav class="pg-nav-drawer" aria-label="Sekcje" style="max-width: 22rem">
    <h2 class="pg-nav-drawer__headline">Sprzedaż</h2>
    <ul class="pg-nav-drawer__list">
        <li><a class="pg-nav-drawer__item" href="#drawer" aria-current="page">{!! \Simplysmart\Polygon\Icons\LocalIconSets::get('lucide')?->svg('file-text', ['class' => 'pg-icon', 'aria-hidden' => 'true']) !!}Faktury</a></li>
        <li><a class="pg-nav-drawer__item" href="#drawer">{!! \Simplysmart\Polygon\Icons\LocalIconSets::get('lucide')?->svg('users', ['class' => 'pg-icon', 'aria-hidden' => 'true']) !!}Kontrahenci</a></li>
        <li><a class="pg-nav-drawer__item" href="#drawer">{!! \Simplysmart\Polygon\Icons\LocalIconSets::get('lucide')?->svg('inbox', ['class' => 'pg-icon', 'aria-hidden' => 'true']) !!}Zamówienia</a></li>
    </ul>
</nav>
```

<a name="bar"></a>
## Nawigacja dolna

Na wąskim ekranie (< 600 px) 3–5 głównych miejsc u dołu: ikona z etykietą, wskaźnik bieżącego.

```blade preview
<div class="pg-demo__stage" style="position: relative; transform: translateZ(0)">
    <nav class="pg-nav-bar" aria-label="Główna">
        <a class="pg-nav-bar__item" href="#bar" aria-current="page"><span class="pg-nav-bar__indicator">{!! \Simplysmart\Polygon\Icons\LocalIconSets::get('lucide')?->svg('home', ['class' => 'pg-icon', 'aria-hidden' => 'true']) !!}</span>Start</a>
        <a class="pg-nav-bar__item" href="#bar"><span class="pg-nav-bar__indicator">{!! \Simplysmart\Polygon\Icons\LocalIconSets::get('lucide')?->svg('file-text', ['class' => 'pg-icon', 'aria-hidden' => 'true']) !!}</span>Faktury</a>
        <a class="pg-nav-bar__item" href="#bar"><span class="pg-nav-bar__indicator">{!! \Simplysmart\Polygon\Icons\LocalIconSets::get('lucide')?->svg('calendar', ['class' => 'pg-icon', 'aria-hidden' => 'true']) !!}</span>Kalendarz</a>
    </nav>
</div>
```

<a name="which"></a>
## Który komponent

Według klasy okna M3 ([Responsywność](responsive.md)):

| Okno | Nawigacja główna |
| --- | --- |
| compact (< 600 px) | nawigacja dolna albo szuflada modalna |
| medium (600–839 px) | pasek nawigacji (rail) albo szuflada modalna |
| expanded i szersze (≥ 840 px) | pasek nawigacji albo stała szuflada |
