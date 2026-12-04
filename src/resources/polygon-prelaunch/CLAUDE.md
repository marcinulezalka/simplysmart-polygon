# Wdrożenie strony prelaunch Polygon — instrukcja dla Claude Code

Ta paczka zawiera gotową stronę powitalną (prelaunch) produktu **Polygon** (Simplysmart) oraz pliki do osadzenia jej w aplikacji **Laravel 13** (PHP 8.3+, MySQL, Apache). Twoje zadanie: wdrożyć ją do projektu, w którym zostałeś uruchomiony, bez zmieniania wyglądu ani zachowania strony.

## Co jest w paczce

```
static/                      ← samodzielny podgląd (otwórz index.html) — źródło prawdy dla wyglądu
  index.html                 ← formularz w trybie demo (data-demo="true"), nic nie wysyła
  css/prelaunch.css
  js/prelaunch.js            ← vanilla JS, bez zależności i bez kroku budowania
  img/                       ← polygon-logo.svg, simplysmart.svg, favicon.svg
laravel/                     ← pliki do skopiowania 1:1 do projektu Laravel
  app/Http/Controllers/PrelaunchController.php
  app/Http/Requests/StorePrelaunchSignupRequest.php
  app/Models/PrelaunchSignup.php
  database/migrations/2026_11_28_000000_create_prelaunch_signups_table.php
  resources/views/prelaunch.blade.php
  routes/prelaunch.php
  public/prelaunch/{css,js,img}/   ← te same pliki co w static/
  tests/Feature/PrelaunchSignupTest.php
```

## Kroki wdrożenia

1. **Rozpoznaj projekt.** Sprawdź wersję Laravela (`php artisan --version`), strukturę `routes/web.php`, czy `/` jest już zajęte i czy projekt używa Pest czy PHPUnit. Niczego nie zakładaj — zajrzyj.
2. **Skopiuj pliki** z `laravel/` do odpowiadających ścieżek w projekcie. Jeśli plik o tej nazwie już istnieje, zatrzymaj się i zapytaj, zamiast nadpisywać.
3. **Podłącz trasy:** w `routes/web.php` dodaj `require __DIR__.'/prelaunch.php';`. Jeśli `/` jest zajęte, zmień ścieżkę GET w `routes/prelaunch.php` (np. `/start`) — nazwy tras `prelaunch` i `prelaunch.store` zostaw, bo używa ich widok i testy.
4. **Migracja:** `php artisan migrate` (tabela `prelaunch_signups`: `email` unikalny, `apps` JSON, `locale`).
5. **Testy:** uruchom `php artisan test --filter=PrelaunchSignupTest`. Test jest w stylu PHPUnit; w projekcie na Pest zadziała bez zmian albo przepisz go na Pest, jeśli tak wygląda reszta testów. Testów nie uruchamiano przy tworzeniu paczki — popraw, jeśli coś nie przechodzi, i opisz co.
6. **Sprawdź w przeglądarce** stronę na domenie lokalnej projektu (`.lo`): cykl animacji, fiszki, formularz po wybuchu, zapis (rekord w bazie), błąd walidacji, zapis bez JS (wyłączony JavaScript → zwykły POST → potwierdzenie).
7. **Commit** tylko gdy użytkownik o to poprosi.

## Jak to działa (żeby niczego nie zepsuć)

- **Cykl animacji** (`js/prelaunch.js`): ładowanie błyskawicy 3D do `data-progress` (73%) → pauza → pęknięcie → wybuch → w miejscu błyskawicy formularz na `data-form-seconds` (15 s) z paskiem odliczania → ponowne ładowanie. Ustawienia są w atrybutach `data-*` na `[data-pg-stage]` w widoku.
- **Odliczanie stoi**, gdy ktoś wypełnia formularz; **animacja stoi**, gdy otwarta jest fiszka. „Zapisz się” / „Zapisz się teraz” otwierają formularz od razu; „Anuluj” i krzyżyk wracają do animacji.
- **Wysyłka:** JS wysyła `fetch` POST z `Accept: application/json` (token z `@csrf` jest w `FormData`). Kontroler zwraca `201` JSON albo `422` z błędami — JS wstawia je pod pola. Bez JS działa zwykły POST: przekierowanie z flagą sesji `prelaunch_subscribed`; widok ustawia wtedy `data-initial="sent"` (albo `form` przy błędach walidacji), więc strona startuje od potwierdzenia/formularza.
- **Pola formularza:** `email` (wymagany) i `apps[]` z wartościami `simplyQ`, `smartBoard`, `simplyTry`, `elearning`, `service`, `planner` (lista w `PrelaunchSignup::APPS`). Ponowny zapis tego samego e-maila aktualizuje moduły zamiast tworzyć duplikat.
- **Limit:** `throttle:5,1` na trasie zapisu; JS pokazuje komunikat przy 429 i 419 (wygasła sesja).
- **Responsywność:** desktop mieści się na jednym ekranie (1440×900); poniżej 860 px fiszki układają się w listę pod błyskawicą, a strona się przewija. `prefers-reduced-motion` wyłącza animacje i od razu pokazuje formularz.

## Zasady

- Nie zmieniaj treści, kolorów ani układu bez prośby — wygląd jest zatwierdzony (wzorzec: `static/index.html`).
- Nie dodawaj zależności npm/composer; strona nie potrzebuje Vite. Jeśli projekt wymusza Vite, możesz przenieść CSS/JS do `resources/`, ale bez zmian w kodzie.
- Teksty są po polsku; komunikaty walidacji są w `StorePrelaunchSignupRequest::messages()`.
- Logika zapisu zostaje w kontrolerze i Form Request — bez logiki w widoku.

## Do ustalenia z użytkownikiem przed produkcją

- **Link w stopce** prowadzi do `https://simplysmart13.local/` — podmień na adres produkcyjny Simplysmart.
- **Fonty** (Inter, Space Grotesk) ładują się z Google Fonts. Jeśli polityka cookies/RODO tego wymaga, pobierz je i podepnij lokalnie przez `@font-face`.
- **Zgoda i polityka prywatności:** formularz zbiera e-mail. Zapytaj, czy dodać checkbox zgody / link do polityki prywatności oraz jak długo przechowywać zgłoszenia.
- **Wysyłka maili w dniu startu** nie jest częścią paczki (są tylko zapisy w bazie). Zapytaj, czy przygotować eksport lub komendę Artisan.
