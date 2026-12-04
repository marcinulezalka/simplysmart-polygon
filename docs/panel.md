# Panel zarządzania

Panel zarządzania to ekrany własnej strefy `polygon` po zalogowaniu (`/polygon/dashboard`, trasy w `src/routes/zone.php`).
Strona startowa po zalogowaniu to pulpit (`Panel\PanelZoneHome`, klucz `home` configu `polygon.zone`). Wygląd to Material
Design 3 (docs/assety.md → „Motyw Material Design”), layout `polygon::layouts.panel` (`resources/scss/polygon/panel.scss`,
`resources/js/panel.js`, wejścia Vite w `Panel\PanelAssets`).

## Layout

- Górny pasek aplikacji: przycisk szuflady (tylko poniżej 840 px i z JS), nazwa aplikacji, tryb koloru i rozmiar tekstu
  (z JS, od 600 px), bezpieczeństwo konta i wylogowanie.
- Szuflada nawigacji z grupami sekcji (`Panel\PanelGroup`). Klasy okna M3: poniżej 840 px szuflada modalna z tłem
  przyciemniającym (Escape i kliknięcie poza nią zamykają, fokus na bieżącej sekcji), bez JS stoi nad treścią; od 840 px
  stoi obok treści.
- Treść: `@section('title')` (nagłówek h1 i `<title>`) i `@section('content')`. Odnośnik „Przejdź do treści” prowadzi do
  `#pg-panel-content`.
- Kontroler ekranu dokłada dane layoutu: `...$screen->data($request)` (`Panel\PanelScreen`: `navigation` — sekcje
  pogrupowane, `sections` — lista widocznych sekcji).

## Sekcje i uprawnienia

Sekcje są w `Panel\PanelNavigation` (trasa, ikona z `View\IconPaths`, grupa; etykiety i opisy w
`polygon::panel.sections.*`). Nawigacja (`Navigation\ZoneNavigation`) pokazuje sekcję, gdy jej trasa istnieje i konto może
ją otworzyć w bieżącym kontekście — uprawnienia czyta z middleware trasy (`Zones\ZonePermission::middleware()`), więc
sekcja nie powtarza ich drugi raz. Nowy ekran wystarczy dodać w `routes/zone.php` z uprawnieniem z
`Zones\PolygonPermission`; sekcja pojawi się w szufladzie i jako karta pulpitu. Sekcja jest bieżąca na swojej trasie i na
trasach z jej prefiksem (`organizations.index` → `organizations.*`).

`Navigation\ZoneNavigation` jest ogólny: paczka strefy może z niego zbudować własną nawigację według uprawnień tras.

## Ikony

`<x-polygon::icon name="…" />` rysuje ikonę konturową 24 × 24 z `View\IconPaths` (ozdobną, `aria-hidden`); nazwę czynności
niesie etykieta elementu. Nieznana nazwa daje pustą ikonę.
