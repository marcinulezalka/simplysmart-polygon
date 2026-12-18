# Wiki, Docs i Preview

Trzy systemy dokumentacji w konwencji docs Laravela i w jednym układzie trzech kolumn (spis bazowy, treść, spis treści
strony). Kod: `src/app/Documentation/`. Widoki górnego paska (`layout.blade.php`, `partials/header.blade.php`) zostają
w `src/resources/views/documentation/` polygonu — zawsze żywe (niżej, „Renderowanie”); widoki kolumn
(`columns.blade.php`, `partials/index.blade.php`, `partials/toc.blade.php`, `example.blade.php`) fizycznie leżą
w `simplysmart/wiki`, pod tym samym namespace'em (`polygon::documentation.*`, bez zmiany wywołań). Poza nimi polygon
ma tylko ekrany własnej strefy `polygon` i stronę startową przed premierą, [strefy.md](strefy.md).

| System | Odbiorca | Katalog | Adres | Dostęp |
| --- | --- | --- | --- | --- |
| Wiki | użytkownik aplikacji (dokumentacja biznesowa) | `wiki/` | `/<slug strefy>/wiki/{strona}` (`<strefa>.wiki.show`) | publiczny |
| Docs | programista (dokumentacja techniczna) | `docs/` | `/<slug strefy>/docs/{strona}` (`<strefa>.docs.show`) | publiczny |
| Preview | programista i projektant (design system) | `preview/` | `/<slug strefy>/preview/{strona}` (`<strefa>.preview.show`) | publiczny |

Wszystkie trzy systemy są publiczne (`AccessTier::Public`) — gość otwiera stronę bez logowania, nawet w strefie
z sesyjnym hashem w adresie (`url_key`), bo trasy dokumentacji nigdy nie leżą pod tym hashem (niżej). Wszystkie
strony mają `noindex`. Strony nie mogą zawierać sekretów ani danych osobowych.

## Strona

- Plik `<strona>.md` (kebab-case, w Wiki i Preview po angielsku), treść po polsku. `README.md` nie jest stroną.
- Układ: `# Tytuł`, lista linków do sekcji, treść, a przed każdym nagłówkiem `<a name="kotwica"></a>`. Lista jest dla GitHuba;
  w aplikacji znika, bo spis treści powstaje z nagłówków `##` i `###`. Nagłówek bez kotwicy dostaje slug jak na GitHubie.
- Alerty: `> [!NOTE]`, `> [!TIP]`, `> [!IMPORTANT]`, `> [!WARNING]`, `> [!CAUTION]`.
- Linki względne: `strona.md#kotwica`, do innego systemu `../wiki/strona.md`. Działają na GitHubie i w aplikacji
  (`Documentation\LinkRewriter`).
- Każda strona jest w spisie `documentation.md` (`- ## Grupa`, pod nią `- [Tytuł](strona.md)`); test pilnuje spisu i linków.
- Strona jest przetwarzana raz i trzymana w cache; zmiana pliku odświeża ją sama. Zmiana wyniku przetwarzania —
  podnieś `MarkdownRenderer::VERSION`.

## Przykład w Preview

Blok kodu z opisem `blade preview` pokazuje się jako żywy przykład nad swoim kodem (`Documentation\PreviewExample`): Blade
renderuje się w osobnej ramce z assetami źródła, w bieżącym trybie koloru i rozmiarze tekstu. Przykłady polygonu
używają motywu Material Design 3 ([assety.md](assety.md#motyw-material-design)); komponenty strefy pokazuje jej paczka.

## Trasy w strefie

`Http\DocumentationRoutes` rejestruje Wiki, Docs i Preview w każdej strefie z ekranami (`ZoneDefinition::hasScreens()`).
Aplikacja bez takiej strefy nie ma dokumentacji. Trasy są zawsze publiczne i zawsze poza prefiksem `{zoneKey}`
(`Zones\ZoneRouteRegistrar`), nawet w strefie z `url_key` — adres strony nigdy nie niesie hasha sesji, niezależnie
od tego, czy odwiedzający jest zalogowany.

## Paczka strefy

Paczka dopisuje swoje katalogi w `register()` providera; jej strony mają adres `<klucz>/<strona>` i stoją w spisie po stronach
polygonu:

```php
$this->callAfterResolving(DocumentationSources::class, static function (DocumentationSources $sources): void {
    $sources->add(new DocumentationSource(DocumentationSystem::Wiki, 'shop', self::ROOT . '/../wiki'));
    $sources->add(new DocumentationSource(DocumentationSystem::Docs, 'shop', self::ROOT . '/../docs', zone: 'shop'));
    $sources->add(new DocumentationSource(DocumentationSystem::Preview, 'shop', self::ROOT . '/../preview', assets: ['shop' => ['resources/scss/app.scss']]));
});
```

Źródło ze strefą widzą tylko jej konta; Docs paczki muszą ją nazwać, a Wiki i Preview bez niej są w każdej strefie z ekranami. Adres strony na ekranie paczki (np. w podpowiedzi „Wiki”) daje
`DocumentationUrls::page(DocumentationSystem::Wiki, 'sign-in', 'limits')` (null poza strefą, gdy stref z ekranami jest kilka).

## Renderowanie: żywe (dev) albo statyczne (produkcja)

Strona ma dwie warstwy, bo tylko jedna z nich da się zamrozić raz na stałe:

- **Górny pasek** (`documentation/layout.blade.php` + `partials/header.blade.php`) jest zawsze w polygonie i zawsze
  żywy, renderowany przy każdym żądaniu — niesie formularz wylogowania (`@csrf`, tylko dla zalogowanego — gość
  dostaje link logowania) i wybór motywu/rozmiaru czcionki z bieżącego ciasteczka odwiedzającego. Tego nie da się
  upiec: token CSRF czy motyw zapisany raz byłby nieważny albo nieaktualny dla każdej innej sesji.
- **`.pg-doc__columns`** (spis boczny, treść, spis treści strony, przełącznik poprzednia/następna) zależy tylko od
  (system, strefa, strona) — bezstanowe, więc dające się wyeksportować raz i serwować bez renderowania przy każdym
  żądaniu. Za kontraktem polygonu `Documentation\Contracts\DocumentationColumnsRenderer::render(DocumentationPage $page, string $zone): string`:

| Implementacja | Pakiet | Kiedy |
| --- | --- | --- |
| `Documentation\StaticColumnsRenderer` | polygon (domyślna, `bindIf`) | zawsze na produkcji (`composer install --no-dev`) — czyta artefakt wyeksportowany komendą `wiki:export --format=columns` (`<katalog źródła>/../docs-static/<system>/<strefa>/<strona>.html`); bez artefaktu pokazuje zastępczy komunikat zamiast błędu 500. |
| `Documentation\LiveColumnsRenderer` | `simplysmart/wiki` (nadpisuje, `bind`) | środowisko deweloperskie (`require-dev` projektu) — woła niezmieniony `Documentation\DocumentationScreen::data()` i renderuje `polygon::documentation.columns` na bieżąco przy każdej zmianie pliku `.md`. |

Treść i przykłady Preview wewnątrz kolumn idą tą samą drogą co dotąd, za dwoma kontraktami polygonu
(`Documentation\Contracts\DocumentationPageLoader`, `DocumentationExampleRenderer`, zawsze wewnętrznie wołane przez
`DocumentationScreen::data()`, nigdy bezpośrednio przez kontroler): bez `wiki` domyślny `StaticPageLoader` czyta
`docs-static/<system>/<strona>.json`, a `NullExampleRenderer` pokazuje zastępczy komunikat dla przykładów Preview
(wymagają żywego Blade z motywem i rozmiarem czcionki gościa — nie dają się zamrozić). Z `wiki` oba są żywe
(`LivePageLoader` + `league/commonmark`, `PreviewExample`).

**Osobny artefakt kolumn na każdą rzeczywistą strefę z dokumentacją** (nie jeden wspólny): adresy w spisie bocznym
(`Documentation\DocumentationUrls::page()`) idą przez bieżącą strefę żądania, więc ta sama treść ma inny, poprawny
adres w każdej strefie — nie da się ich zapiec wspólnie, nawet gdy zestaw widocznych źródeł jest identyczny.
`wiki:export` renderuje więc każdą stronę osobno dla każdej strefy z `ZoneDefinition::hasScreens()` (ten sam warunek,
pod którym w ogóle rejestrują się jej trasy dokumentacji), wiążąc na czas renderowania tę strefę przez
`Contracts\CurrentZone::within()` (tak jak normalnie robi to middleware `UseZone` przy żywym żądaniu — w komendzie
konsolowej go nie ma).

Przed wdrożeniem uruchom `php artisan wiki:export` (domyślnie `--format=json,columns`) i commituj `docs-static/`
(analogicznie do `public/build/` — [assety.md](assety.md)); bez tego strony bez wcześniej wyeksportowanego artefaktu
pokażą zastępczy komunikat. Opcjonalnie `wiki:export --format=html,md` (albo `--format=all`) publikuje samodzielne,
statyczne pliki `docs-publish/<system>/<strona>.{html,md}` do rozpowszechnienia poza aplikacją (bez logowania do
strefy) — szczegóły: `README.md` paczki `simplysmart/wiki`.
