# Assety paczek i tryby kolorystyczne

## Build: Vite w każdej paczce

Jedno `npm run build` / `npm run dev` w projekcie buduje assety wszystkich paczek z `vendor/simplysmart/*` i projektu.
Skrypty projektu wołają orkiestrator `node vendor/simplysmart/polygon/bin/assets.mjs {build|dev}`.

- **Paczka:** w katalogu głównym `vite.config.js` eksportujący zwykły obiekt konfiguracji Vite, bez importu `vite`
  (paczki leżą poza projektem i nie widzą jego `node_modules`), np.
  `export default { build: { rollupOptions: { input: ['resources/scss/app.scss'] } } }`. Konfiguracja paczki w układzie `src/` (docs/strefy.md → „Układ paczki”) ma `root: 'src'`: wejścia
  i klucze manifestu liczą się od `src/`, a build trafia do `src/public/build/`. Źródła w `src/resources/scss/`,
  `src/resources/js/`. Opcjonalny `package.json` (`"private": true`, `"name": "@simplysmart/<paczka>"`)
  tylko jako opis — zależności npm są w projekcie. JS paczki może importować pakiety npm projektu (`import 'iconify-icon'`):
  orkiestrator rozwiązuje gołe importy z plików paczki od katalogu projektu (wtyczka `projectModules`).
- **Tailwind w paczce:** paczka z własnym, niezależnym od jej zwykłego SCSS tematem Tailwind (np. osobny layout)
  dodaje `tailwind: true` do swojego `vite.config.js` (zdjęte przed scaleniem configu, nie trafia do Vite) —
  orkiestrator doda plugin `@tailwindcss/vite` z `node_modules` projektu, tym samym sposobem co ładuje samo Vite.
  Wejście z `@import 'tailwindcss';` i własnym `@theme` idzie obok zwykłych wejść SCSS paczki (inny plik, inny prefiks
  klas/tokenów — patrz „Prefiks paczki” niżej).
- **Orkiestrator:** Vite i preprocesory (np. `sass`) z `node_modules` projektu; każda paczka trafia do swojego
  `public/build/` w katalogu `root` (`src/public/build/`) z `manifest.json` i bazą `/vendor/<paczka>/build/`. `build` buduje paczki po kolei, a na końcu
  projekt jego stockowym `vite.config.js`; błąd dowolnego builda kończy proces kodem 1. `dev` przebudowuje paczki przy
  zmianie (odświeżenie strony) i równolegle uruchamia serwer dev Vite projektu.
- **Build w repozytorium paczki:** `src/public/build/` paczki jest commitowany — serwery instalują paczki z Gita i nie
  potrzebują Node. Po zmianie stylów: `npm run build`, potem commit paczki razem z buildem.
- **Serwowanie:** paczka rejestruje katalog `public/` w providerze:
  `$this->callAfterResolving(PackageAssets::class, fn (PackageAssets $assets) => $assets->add('<paczka>', self::ROOT . '/public'))`.
  `php artisan polygon:assets` tworzy symlink `public/vendor/<paczka>` (`--copy` kopiuje, gdy hosting nie obsługuje
  symlinków); deploy uruchamia ją sam (`remote.sh`, przed cache). `public/vendor/` projektu jest ignorowany przez git.
- **Widoki:** `@packageAssets('<paczka>', ['resources/scss/app.scss', …])` zamiast `@vite` — znaczniki w kolejności
  wejść, manifest czytany wprost z paczki (`Assets\PackageAssets`), więc testy nie potrzebują symlinku. Brak builda
  albo wejścia to wyjątek z podpowiedzią `npm run build`.

## Tryby kolorystyczne

`Enums\ColorTheme`: `auto` (według systemu: `prefers-color-scheme`, a przy `prefers-contrast: more` duży kontrast),
`light`, `dark`, `wcag` (kontrast co najmniej 4.5:1, WCAG 2.2 AA) i `wcag-contrast` (co najmniej 7:1, AAA).

- Wybór zapisuje skrypt przełącznika strefy w ciasteczku `polygon_theme` (wspólne dla stref, bez szyfrowania —
  `Providers\AssetsServiceProvider` wyłącza je z `EncryptCookies`); serwer czyta je przez `View\ColorThemePreference`
  (nieznana wartość to `auto`) i wstawia w `data-theme` na `<html>`, więc strona nie miga po załadowaniu.
- Po zalogowaniu tryb i rozmiar tekstu zapisane na koncie (`Profile\AccountAppearance`, `json_default_settings.appearance`) mają
  pierwszeństwo przed ciasteczkami, więc konto widzi swój wygląd na każdym urządzeniu. Przełącznik zapisuje je na koncie,
  gdy jego kontener ma `data-pg-appearance-url` (trasa `<strefa>.account.appearance`, PUT JSON `theme` / `font_size`)
  i `data-pg-appearance-token` (CSRF) — `saveAccountPreference()` z `resources/js/preferences.js`; robią to panel
  i dokumentacja.
- Każda strefa z widokami ma własne arkusze tokenów: `src/resources/scss/<strefa>/theme.scss` (jasny i ciemny, `auto`
  przez media query), `<strefa>/wcag/theme.scss` i `<strefa>/wcag-contrast/theme.scss`, ładowane w tej kolejności po
  arkuszu komponentów. Komponenty używają tylko tokenów strefy.
- **Prefiks paczki:** każda paczka z widokami ma własny, krótki prefiks klas i zmiennych CSS (`.<prefiks>-*`,
  `--<prefiks>-*`, znaczniki skryptów `data-<prefiks>-*`), różny od prefiksów innych paczek, więc arkusze stref się
  nie nadpisują; selektory elementów (`body`, `h1`, `a`) tylko w arkuszu strefy, która ładuje go na własnych stronach.
- **Wymagania WCAG 2.2** (kontrast tekstu 4.5:1, obramowania kontrolek i fokus 3:1, widoczny fokus) obowiązują w każdym
  trybie, a `wcag-contrast` ma kontrast tekstu 7:1. W trybach WCAG stanów treści nie wyszarza się przezroczystością
  (obniża kontrast) — tylko elementy nieaktywne.

## Motyw Material Design

Strefa `polygon` ma motyw w Material Design 3 (M3): tokeny systemowe `--md-sys-*` i kroje `--md-ref-typeface-*`
w `src/resources/scss/polygon/{theme,wcag/theme,wcag-contrast/theme}.scss` i komponenty M3 w klasach `.pg-*`
w `polygon/components.scss` (przyciski wszystkich wariantów, przyciski z ikoną, FAB, przyciski segmentowe, karty, pola
tekstowe z obrysem, checkbox, radio, przełącznik, chipy, odznaki, alerty, listy, tabele, zakładki, górny pasek, szuflada,
nawigacja dolna i pasek nawigacji, menu, okno dialogowe, postęp, avatar oraz kolory toastów, dzwonka, panelu akcji
i klawiatury PIN-u). Wejścia: `Theme\ThemeAssets::ENTRIES`; podgląd na żywo: całe Preview. Używają go ekrany logowania
i konta, dokumentacja i strona przed premierą; strefa z własnym motywem go nie ładuje, a mechanizmy polygonu (toasty,
dzwonek, panel akcji) maluje sama.

- **Kolory:** role M3 (`primary`, `secondary`, `tertiary`, `error` z kontenerami i parami `on-*`, powierzchnie `surface`
  i `surface-container-*`, `outline`, `outline-variant`, `inverse-*`) ze schematu tonal spot z koloru marki #0f766e,
  kolory własne `success`, `warning`, `info` zharmonizowane z nim i rozszerzenie `focus-ring` (obrys fokusu). Tryby:
  jasny i ciemny — kontrast standardowy, `wcag` — jasny o kontraście średnim, `wcag-contrast` — ciemny o kontraście
  wysokim; w trybach WCAG bez cieni, krawędź uniesionych elementów rysuje `--md-sys-elevation-edge`. Paletę przelicza
  `bin/theme-palette.mjs` (narzędzie Google `@material/material-color-utilities`) tylko przy zmianie koloru marki.
- **Typografia:** Roboto Flex (OFL) hostowany w paczce (`resources/fonts/roboto-flex`, latin i latin-ext, oś grubości),
  15 stylów skali M3 w tokenach `--md-sys-typescale-*` (skrót `font`) i klasach `.pg-<styl>`.
- **Kształty, elevation, stany, ruch:** `--md-sys-shape-corner-*`, `--md-sys-elevation-level1`–`3`, warstwa stanu
  (`--md-sys-state-*`: najechanie 8%, fokus i wciśnięcie 10%, nieaktywne 12% / 38%), `--md-sys-motion-*`.
- **WCAG 2.2:** każdy tryb spełnia AA (tekst i pary `on-*` 4.5:1, obrysy i fokus 3:1), `wcag-contrast` — kontrast AAA
  (7:1); pilnuje tego `tests/Theme/ThemeTokensTest` dla każdej pary rola i tło. Obrys fokusu 3 px z odstępem, cele
  dotyku 24 px (przyciski 48 px), `forced-colors` i `prefers-reduced-motion` — w `components.scss`; strona `<body>`
  dostaje klasę `pg-body`.
- **Responsywność:** progi klas okna M3 w `rem` — compact < 37.5rem (600 px), medium, expanded od 52.5rem (840 px),
  large od 75rem (1200 px); opis: Preview → Responsywność.
- Tokeny każdego trybu są w jednym mixinie o nazwie trybu (`light`, `dark`, `wcag`, `wcag-contrast`), wspólne — w `base`.
  `Theme\ThemeTokens` czyta je z arkuszy, więc nowy token pojawia się w Preview sam. Każdy tryb ma komplet tokenów.
- Layout obszaru logowania (`polygon::layouts.sign-in`) ma osobny arkusz `polygon/sign-in.scss` (`Theme\ThemeAssets::SIGN_IN`); opis:
  [Layout logowania](strefy.md#layout-logowania).
- Nowy komponent: klasa w `components.scss` (tylko tokeny M3, wzór i nazwy z m3.material.io) i strona z przykładem
  w `preview/`, w swojej grupie spisu (podstawy, komponenty, cały motyw); opis wspólny dla wielu stron trafia do
  „Zasad globalnych” na jego końcu.

## Edytor treści

`<x-polygon::rich-text id name label value hint>` (`resources/views/components/rich-text.blade.php`, teksty
`polygon::rich_text.*`) to edytor WYSIWYG dłuższych treści: pasek formatowania M3 (zwykły tekst, nagłówek, podtytuł,
pogrubienie, kursywa, listy, cytat, odnośnik, cofnij, ponów) i pole edycji. Podgląd: Preview → Edytor treści.

- **Zapis w Markdown:** formularz wysyła pole `name` z Markdown, więc model, walidacja i wersje się nie zmieniają.
  Skrypt (`resources/js/rich-text.js`, w wejściu panelu) po każdej zmianie zamienia treść edytora na Markdown — tylko
  obsługiwany zestaw (nagłówki `##` i `###`, akapity, pogrubienie, kursywa, listy, cytat, odnośniki, łamanie wiersza);
  znaki specjalne wpisane jako tekst dostają ucieczkę. Niezmieniona treść zostaje w polu bez przeformatowania.
- **Wyświetlanie:** `View\RichText::html($markdown)` (GFM; surowy HTML z treści jako tekst, bez odnośników
  `javascript:` i `data:`) — ten sam HTML dostaje edytor i strona z treścią.
- **Wklejanie:** HTML ze schowka jest zawężany do obsługiwanych znaczników bez atrybutów (odnośnik tylko `https://`,
  `http://`, `mailto:`, ścieżka od `/` albo `#`); przeciąganie treści jest wyłączone.
- **Dostępność:** pole edycji ma `role="textbox"`, `aria-multiline` i etykietę; pasek to `role="toolbar"` z jednym
  przystankiem Tab (strzałki, Home, End), przełączniki z `aria-pressed`, skróty Ctrl+B, Ctrl+I, Ctrl+K. Bez JS zostaje
  pole z Markdown; pole wyłączone (np. `<fieldset disabled>`) pokazuje treść bez paska (`aria-readonly`).

## Pola dodatkowe

`<x-polygon::attributes-editor :items section readonly>` (`resources/views/components/attributes-editor.blade.php`,
teksty `polygon::forms.attributes.*`) to edytor własnych pól rekordu: wiersze grupa, nazwa i wartość z dodawaniem
i usuwaniem. Dane trzyma `Attributes\CustomAttributes` w `json_attributes.custom.<sekcja>` każdego modelu
z `Contracts\HasJsonAttributes` (sekcja domyślna `default`, nazwy `[a-z0-9_]`).

- **Formularz:** pola `custom_attributes[<sekcja>][<n>][group|name|value]`; reguły `CustomAttributes::rules()` (do 50
  wierszy, nazwa i grupa do 100 znaków, wartość do 1000), zapis `save($record, CustomAttributes::fromInput(...))`.
  Wiersz bez nazwy nie jest zapisywany, sekcja bez wierszy znika; formularz bez pola nie zmienia nic.
- **Skrypt** (`resources/js/attributes-editor.js`, w wejściu panelu): „Dodaj pole” dokłada wiersz z `<template>`
  i przenosi do niego fokus, usunięcie przenosi fokus na sąsiedni wiersz albo przycisk dodawania, numeracja nazw
  i identyfikatorów jest przeliczana. Bez JS zostaje jeden pusty wiersz na zapis.
- **Tylko odczyt** (`readonly`): lista `<dl>` pól po grupach albo komunikat o braku pól.

## Flagi

`<x-polygon::flag code label size>` (`resources/views/components/flag.blade.php`, Preview → Flagi) rysuje flagę kraju
albo języka z kodu `flag_icon` słowników. Pliki SVG flag-icons 4:3 (MIT, `resources/flags/LICENSE.txt`) leżą w paczce,
a serwuje je publiczna trasa `polygon.flags.show` (`/polygon/flagi/{kod}.svg`, `Http\FlagController`, `View\FlagIcons`)
z rocznym cache, `nosniff` i CSP bez skryptów. Kod spoza zestawu dostaje neutralną flagę `xx`, kod spoza wzoru — 404.
Strefa może podać adres flagi w szablonie (np. obrazek po wyborze kraju w JS) przez `route('polygon.flags.show', …)`.

## Rozmiar czcionki

`Enums\FontSize`: `a` (standardowy), `aa` (powiększony) i `aaa` (znacznie powiększony) — ten sam mechanizm co tryb
kolorystyczny, niezależny od niego (można łączyć np. `wcag-contrast` z `aaa`).

- Wybór zapisuje skrypt przełącznika strefy w ciasteczku `polygon_font_size` (wspólne dla stref, bez szyfrowania —
  `Providers\AssetsServiceProvider` wyłącza je z `EncryptCookies`); serwer czyta je przez `View\FontSizePreference`
  (nieznana wartość to `a`) i wstawia w `data-font-size` na `<html>`, więc strona nie miga po załadowaniu.
- Każda strefa skaluje swój root font-size w `src/resources/scss/<strefa>/theme.scss`, obok reguł trybu
  kolorystycznego: `:root[data-font-size='aa']` i `:root[data-font-size='aaa']` (rem-y komponentów przeliczają się
  automatycznie — tokeny motywu nie wymagają zmian).

## Bazowe zasady UI stref

Wspólne dla każdej strefy z widokami: design system to Material Design 3 (tokeny i nazwy — z prefiksem paczki; wzór
wartości: motyw strefy `polygon`, [Motyw Material Design](#motyw-material-design)):

1. **Kształty** ze skali M3 (`extra-small` pola i menu, `small` chipy, `medium` karty, `large` szuflady, `extra-large`
   okna dialogowe, `full` przyciski); kontener z zaokrąglonym elementem blisko krawędzi ma promień zewnętrzny =
   wewnętrzny + padding.
2. **Elevation** tylko z tokenów poziomów M3; warstwy rozróżniają przede wszystkim powierzchnie `surface-container-*`,
   cień tylko tam, gdzie element unosi się nad treścią. Motywy WCAG — bez cieni, z obrysem krawędzi.
3. **Powierzchnie:** tło strony `surface`, karty i panele na kolejnych `surface-container-*`, paski po przewinięciu
   `surface-container`.
4. **Przyciski M3:** wysokość 40 px, kształt pigułki, cel dotyku 48 px; jedna akcja wypełniona na ekran, reszta tonalna,
   z obrysem albo tekstowa; ikona przed etykietą („dalej” po niej); najechanie, fokus i wciśnięcie — warstwa stanu, bez
   przesuwania; pełna szerokość tylko w formularzach logowania i na wąskim ekranie.
5. **Czcionki** z licencją OFL hostowane w paczce (woff2, zestawy latin i latin-ext), bez ładowania z Google; kroje
   płatne tylko z licencją.
6. **WCAG 2.2 AA w każdym trybie** (AAA kontrastu w `wcag-contrast`), układ według klas okna M3 bez poziomego
   przewijania przy 320 px.
