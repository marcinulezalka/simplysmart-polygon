# Wiki, Docs i Preview

Trzy systemy dokumentacji w konwencji docs Laravela i w jednym układzie trzech kolumn (spis bazowy, treść, spis treści
strony). Kod: `src/app/Documentation/`, widoki: `src/resources/views/documentation/` (poza nimi polygon ma tylko ekrany własnej strefy `polygon` i stronę startową przed premierą, [strefy.md](strefy.md)).

| System | Odbiorca | Katalog | Adres | Dostęp |
| --- | --- | --- | --- | --- |
| Wiki | użytkownik aplikacji (dokumentacja biznesowa) | `wiki/` | `/<slug strefy>/wiki/{strona}` (`<strefa>.wiki.show`) | każde zalogowane konto strefy |
| Docs | programista (dokumentacja techniczna) | `docs/` | `/<slug strefy>/docs/{strona}` (`<strefa>.docs.show`) | każde zalogowane konto strefy |
| Preview | programista i projektant (design system) | `preview/` | `/<slug strefy>/preview/{strona}` (`<strefa>.preview.show`) | każde zalogowane konto strefy |

Żaden system nie jest publiczny: gość trafia na logowanie strefy, a po nim na stronę. Wszystkie strony mają `noindex`.
Widzi je każde konto strefy, więc strony nie zawierają sekretów ani danych osobowych.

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
Aplikacja bez takiej strefy nie ma dokumentacji. W strefie z `url_key` strony są pod hashem sesji, a
`/<slug>/<system>/{strona}` (`<strefa>.<system>.entry`) to wejście dla linków spoza strefy: gość loguje się i wraca na stronę.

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

Trasy, kontroler, widoki i rejestr źródeł (wyżej) są zawsze w polygonie, nawet bez `simplysmart/wiki`. Samo
renderowanie Markdown i przykładów Preview jest za dwoma kontraktami polygonu
(`Documentation\Contracts\DocumentationPageLoader`, `DocumentationExampleRenderer`):

- **Bez `simplysmart/wiki`** (zawsze na produkcji — `composer install --no-dev`, paczka jest tam wyłącznie
  `require-dev`): domyślny `Documentation\StaticPageLoader` czyta artefakt wyeksportowany wcześniej komendą
  `wiki:export` (`<katalog źródła>/../docs-static/<system>/<strona>.json`); strona bez artefaktu pokazuje zastępczy
  komunikat zamiast błędu. Przykłady Preview (`Documentation\NullExampleRenderer`) pokazują zastępczy komunikat —
  wymagają żywego renderowania Blade z motywem i rozmiarem czcionki gościa, więc nie dają się zamrozić statycznie.
- **Z `simplysmart/wiki`** (środowisko deweloperskie, `require-dev` projektu): `WikiServiceProvider` nadpisuje oba
  bindingi żywym renderowaniem (`LivePageLoader` + `league/commonmark`, `PreviewExample`) — treść `.md` renderuje się
  na bieżąco przy każdej zmianie pliku.

Przed wdrożeniem uruchom `php artisan wiki:export` i commituj `docs-static/` (analogicznie do `public/build/` —
[assety.md](assety.md)); bez tego strony bez wcześniej wyeksportowanego artefaktu pokażą zastępczy komunikat.
Opcjonalnie `wiki:export --format=html,md` (albo `--format=all`) publikuje samodzielne, statyczne pliki
`docs-publish/<system>/<strona>.{html,md}` do rozpowszechnienia poza aplikacją (bez logowania do strefy) —
szczegóły: `README.md` paczki `simplysmart/wiki`.
