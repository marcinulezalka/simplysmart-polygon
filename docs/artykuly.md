# Artykuły

Publiczne artykuły do udostępniania w mediach społecznościowych: `/artykuly/<tytuł>` (`polygon.articles.show`,
`src/routes/articles.php`). Trasa leży poza strefami i nie ma grupy middleware `web`: bez logowania, sesji
i ciasteczek. Artykuły są częścią publicznej witryny simplysmart.pl: działają tylko z `POLYGON_PUBLIC_SITE=true`
(`Http\Middleware\RequirePublicSite`), na innych wdrożeniach dają 404.

Polygon daje tylko silnik: strony (`views/articles/`), trasy, style i kontrakt. Treść dostarcza paczka, która rejestruje
swoje artykuły; nieznany slug daje 404.

| Adres | Trasa | Strona |
| --- | --- | --- |
| `/artykuly` | `polygon.articles.index` | wszystkie artykuły, od najnowszego |
| `/artykuly/kategoria/<slug>` | `polygon.articles.category` | kategoria: `Str::slug(topic())` |
| `/artykuly/archiwum/<rok>[/<miesiąc>]` | `polygon.articles.archive` | archiwum roku albo miesiąca |
| `/artykuly/<slug>` | `polygon.articles.show` | artykuł z hashtagami (`hashtags()`) na końcu |

Każda strona ma z lewej nawigację (`views/articles/nav.blade.php`): kategorie z liczbą artykułów, a pod nimi archiwum
lat i miesięcy (`Articles\ArticleRegistry::categories()`, `archive()`). Pusta kategoria albo okres daje 404.

Nad treścią artykułu i na jej końcu są ikony (`views/articles/share.blade.php`, Lucide z `resources/icons/lucide.json`):
udostępnij (okno `<dialog>` z adresem, ikoną kopiowania i instrukcją; Esc zamyka, fokus wraca na ikonę), LinkedIn,
a gdy `pdfPath()` nie jest null także pobranie PDF i jego druk (PDF w ukrytej ramce i okno drukowania przeglądarki,
w razie blokady PDF w nowej karcie).

Pod treścią jest wspólna stopka publicznych stron `<x-polygon::site-footer>` (ta sama co na stronie startowej i w
dokumentach prawnych): mapa strony z kategoriami artykułów, prawa autorskie i znak simplysmart przycięty od dołu.
Treść leży w `.pg-site-sheet` (co najmniej wysokość ekranu) nad stopką `position: sticky`, więc przy przewijaniu
na koniec strona przesuwa się do góry i odsłania stopkę; przy `prefers-reduced-motion` stopka stoi pod treścią
(`resources/scss/polygon/site-footer.scss`, `ThemeAssets::ARTICLE` i `PRELAUNCH`).

## Artykuł w paczce

1. Klasa (np. enum) z `Contracts\PublicArticle`: slug to tytuł jako slug (`Str::slug()`), do tego teksty, widok treści
   (`contentView()`, np. `shop::articles.content.<slug>`) i ścieżki obrazów (`imagePath()`).
2. Rejestracja w providerze paczki:
   `$this->callAfterResolving(ArticleRegistry::class, fn (ArticleRegistry $articles) => $articles->add(...Article::cases()))`.
3. Obrazy w `public/` paczki zarejestrowanym w `Assets\PackageAssets` (symlink `public/vendor/<paczka>` z
   `php artisan polygon:assets`, [assety.md](assety.md)): `cover.jpg` (864 × 1152) i `og.jpg` (1200 × 630, podgląd linku).

Style: `resources/scss/polygon/article.scss` (`ThemeAssets::ARTICLE`): nagłówek z okładką, tekst, tabele, ramki
`.pg-article__figure` i izometryczne diagramy `.pg-iso`.
