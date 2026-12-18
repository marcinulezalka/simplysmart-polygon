# Wydania i wdrożenia

Narzędzia paczki `simplysmart/polygon` (przestrzeń nazw `Simplysmart\Polygon\Deploy\`, bez zależności od Laravela). Projekt uruchamia polecenia przez `vendor/bin/`.

| Polecenie | Co robi |
|---|---|
| `vendor/bin/version-release [--dry-run] [--major-confirm] [--root=<katalog>]` | Wydanie SemVer z sekcji `[Unreleased]` w `CHANGELOG.md`: podbija `VERSION` i datuje sekcję. |
| `vendor/bin/deploy <projekt> [--dry-run] [--with-push] [--fresh] [--production\|--no-production] [--root=<katalog>]` | Wdrożenie: przed-produkcja na tym komputerze, potem produkcja przez SSH; z `--fresh` baza od nowa (po potwierdzeniu). |
| `vendor/bin/composer-private [--deploy] [--dry-run] [--root=<katalog>]` | Instalacja paczek prywatnych z `private-packages.json` (poza repozytorium); z `--deploy` manifest wdrożeniowy. |

Polecenia działają na katalogu, z którego je uruchomiono (repozytorium projektu). `--root=` wskazuje inny.

## Paczki prywatne (`vendor/bin/composer-private`)

Paczka prywatna (prywatne repozytorium) nie może pojawić się w publicznym repozytorium projektu — ani w `composer.json`
i `composer.lock`, ani w dokumentacji. Projekt trzyma ją poza gitem:

1. `private-packages.json` (git-ignorowany): `{"require": {"<vendor>/<paczka>": "@dev"}}`.
2. `composer private:install` (`vendor/bin/composer-private`) scala listę z `composer.json` w `composer.private.json`
   (git-ignorowany; przy pierwszym uruchomieniu kopiuje `composer.lock` jako `composer.private.lock`) i uruchamia
   `COMPOSER=composer.private.json composer update <paczki prywatne>`.
3. Paczka trafia do `vendor/` obok publicznych z ogólnego repozytorium path projektu (np. `../packages/*/*`), więc
   jej nazwy nie ma w żadnym pliku repozytorium.

Zwykły `composer install/update/require/remove` działa na publicznym `composer.json` i usuwa paczki prywatne z
`vendor/` — po nim uruchom ponownie `composer private:install`. Projekt ignoruje w gicie `private-packages.json`,
`composer.private.json` i `composer.private.lock`. Bez listy polecenie kończy się sukcesem (publiczny klon nic nie
instaluje).

## Manifest wdrożeniowy (`vendor/bin/composer-private --deploy`)

Lokalnie paczki z repozytoriów `path` (np. `../packages/*/*`) są dowiązaniami, a `composer.lock` zapisuje je jako „z
katalogu”. Na serwerze tych katalogów nie ma, więc `--deploy` buduje osobny manifest (`Deploy\PrivatePackages\DeployLock`):

- `composer.deploy.json`: `composer.json` bez repozytoriów `path`, z repozytorium VCS (adres `git remote origin`) każdej
  paczki z tych katalogów, którą projekt wymaga (`require`, `require-dev`, paczki prywatne), i z dopisanymi paczkami
  prywatnymi (`DeployManifest`);
- `composer.deploy.lock`: kopia `composer.private.lock` (albo `composer.lock`) zaktualizowana przez
  `composer update <paczki> --no-install --no-scripts`, czyli paczki przypięte do commitów z repozytoriów zdalnych, `vendor/` bez zmian.

Stary manifest jest usuwany przed zbudowaniem nowego (także po błędzie composera), więc nie da się wdrożyć
nieaktualnego. Paczka z commitami nieobecnymi w jej `origin` (także bez gałęzi śledzonej) dostaje ostrzeżenie (lock wskaże kod z repozytorium zdalnego; `vendor/bin/deploy --with-push` ją wypycha), paczka
bez `origin` to błąd. Projekt bez paczek z repozytoriów `path` manifestu nie potrzebuje. Composer na komputerze
deweloperskim potrzebuje dostępu do prywatnych repozytoriów (`composer config -g github-oauth.github.com <token>`).
Oba pliki dodaj do `.gitignore` projektu.

Paczki pominięte we wdrożeniu (`--without=shop,board`, a w `vendor/bin/deploy` klucz `DEPLOY_WITHOUT` konfiguracji
projektu; nazwa bez dostawcy oznacza `simplysmart/<nazwa>`) znikają z `require` i `require-dev` manifestu, także gdy są
prywatne, więc `composer update` usuwa je z `composer.deploy.lock`, a przed-produkcja i serwer ich nie instalują. Tak jeden
projekt wdraża się na serwer bez paczek innych serwisów. Ich tabel i wierszy `migrations` deploy nie rusza — usuwa się je
ręcznie (po kopii bazy). Pominięta paczka wymagana przez inną wdrażaną kończy budowę manifestu błędem composera.

`simplysmart/wiki` (silnik renderujący Wiki/Docs/Preview, `docs/dokumentacja.md`) jest `require-dev` projektu i
polygonu, więc bez `DEPLOY_WITHOUT=wiki` w konfiguracji wejdzie do manifestu i będzie wymagać działającego zdalnego
`origin` — mimo że `composer install --no-dev` (niżej) go i tak nigdy nie zainstaluje. Każda konfiguracja projektu
(`infrastructure/deploy/vendors/`) powinna mieć `DEPLOY_WITHOUT=wiki` (dopisz do istniejącej listy, jeśli projekt już
pomija inne paczki). Przed wdrożeniem uruchom `php artisan wiki:export` i commituj `docs-static/` w repozytorium
paczki, której treść eksportujesz — bez tego strona bez wcześniej wyeksportowanego artefaktu pokaże zastępczy
komunikat zamiast treści (analogicznie do `public/build/` — [assety.md](assety.md)).

## Struktura

- `bin/`: punkty wejścia (`deploy`, `package-check`, `version-release`) i wspólny `autoload.php`, który bierze autoloader Composera projektu.
- `src/app/Deploy/Console/`: wspólna warstwa poleceń (`Output`, `CommandLine`, `Confirmation`, `ExitCode`).
- `src/app/Deploy/Release/`: wydania (`Changelog`, `ReleaseBump`, `SemanticVersion`, `ReleasePlanner`…).
- `src/app/Deploy/Checks/`: bramki paczek projektu (`PackageCheckCommand`, `InstalledPackages`).
- `src/app/Deploy/Deployment/`: wdrożenia (`DeployCommand`, `DeployOptions`, `ProjectConfig`, `RemoteScript`, `RepositoryCheck`…).
- `src/app/Deploy/PrivatePackages/`: paczki prywatne i manifest wdrożeniowy (`PrivatePackages`, `DeployLock`, `DeployManifest`, `PathRepositories`, `GitRepositorySource`…).
- `src/app/Deploy/Process/`: uruchamianie procesów (`ProcessRunner`, `SystemProcessRunner`).
- `src/resources/deploy/remote.sh`: część serwerowa, uruchamiana przez `bash -s` lokalnie (przed-produkcja) i przez `ssh` (produkcja).
- `src/resources/deploy/deploy-vendor.env.example`: wzór konfiguracji projektu.

## Wdrożenie (`vendor/bin/deploy`)

1. Z `--with-push` najpierw wypycha paczki z repozytoriów path wymagane przez projekt, które mają commity nieobecne w ich `origin` (`git push --set-upstream origin HEAD`, więc także paczkę bez gałęzi śledzonej), potem projekt; błąd `git push` zatrzymuje wdrożenie, a `--dry-run` tylko wymienia paczki do wypchnięcia.
   Potem sprawdza, czy repozytorium projektu jest wypchnięte. Niewypchnięte commity projektu zatrzymują wdrożenie, chyba że podasz `--with-push`; niewypchnięta paczka bez `--with-push` daje tylko ostrzeżenie (krok 3).
2. Poza `--dry-run`: `EnvKeyCheck` sprawdza `APP_KEY` i `POLYGON_HMAC_KEY` w każdym istniejącym wzorcu środowiska
   (`<projekt>.env.local`, `<projekt>.env.production`) — pusty klucz pyta osobno, w każdym pliku osobno (bez
   terminala albo bez zgody plik zostaje bez zmian). Zgoda dopisuje losowy klucz wprost do pliku, nigdy go nie
   wypisując. Pusty `APP_KEY` wzorca produkcji jest zwykle zamierzony — serwer zachowuje swój działający klucz
   (niżej → „Środowisko serwera”), więc pytanie o niego ostrzega przed wygenerowaniem nowego na serwerze, który
   już działa; pusty `POLYGON_HMAC_KEY` jest bezpiecznym stanem domyślnym (`HmacKey` spada na `APP_KEY`), a ustawienie go na
   bazie z kontami jest nieodwracalne ([strefy.md → „Bezpieczeństwo żądań”](strefy.md#bezpieczeństwo-żądań)).
3. Buduje świeży manifest wdrożeniowy (jak `composer-private --deploy`; `--dry-run` tylko wymienia paczki). Błąd zatrzymuje wdrożenie.
4. Aktualizuje przed-produkcję (`PREPRODUCTION_PATH`, klon repozytorium na tym komputerze): kopiuje do niej manifest (i plik instalacji, niżej) i uruchamia `remote.sh`: `git pull`, `composer install --no-dev` z manifestu (bez niego z `composer.lock`), migracje, `polygon:install`, assety paczek (`polygon:assets`, [assety.md](assety.md)), link dysku publicznego (`storage:link`, tylko gdy brak `public/storage` — np. zdjęcia produktów), publikacje paczek projektu (niżej), odświeżony cache konfiguracji, tras i widoków. Gdy obok konfiguracji leży wzorzec `<projekt>.env.local`, kopiuje go jako `.env.production` przed-produkcji (uprawnienia 600), a skrypt tworzy z niego `.env`; bez wzorca `.env` zostaje bez zmian (środowisko serwera i kolejka — niżej).
5. Pyta, czy wdrożyć produkcję (bez terminala odpowiedź to „nie”; `--production` / `--no-production` pomija pytanie), wysyła manifest i wzorzec środowiska `<projekt>.env.production` (gdy jest) do `DEPLOY_PATH` (`scp`) i uruchamia ten sam skrypt na serwerze przez `ssh`. Skrypt dostaje nazwę manifestu w `DEPLOY_COMPOSER_MANIFEST`; bez niej (ręczne uruchomienie) instaluje z `composer.lock`.

### Publikacje paczek (`extra.simplysmart.deploy.artisan`)

Paczka wymienia w `composer.json` polecenia artisana, które muszą się wykonać na serwerze po każdej instalacji (np.
publikacja dokumentów albo treści startowych — polecenia idempotentne, sama nazwa bez argumentów):

```json
"extra": {"simplysmart": {"deploy": {"artisan": ["shop:catalog:publish"]}}}
```

Deploy zbiera je z paczek wdrażanego projektu (`DEPLOY_PACKAGES` albo `simplysmart/<projekt>` z zależnościami — paczki
innych projektów zainstalowane na tym samym serwerze są pomijane) i przekazuje skryptowi w `DEPLOY_ARTISAN`; `remote.sh`
uruchamia je po migracjach, `polygon:install` i assetach, a przed zbudowaniem cache widoków. `--dry-run` je wymienia.

### Cache i opcache

`remote.sh` zaraz po instalacji paczek czyści cache konfiguracji, tras, widoków i zdarzeń oraz skompilowane pliki
(`config:clear`, `route:clear`, `view:clear`, `event:clear`, `clear-compiled`), więc migracje i instalacja działają na
nowym kodzie bez cache z poprzedniego wdrożenia. Po migracjach `optimize:clear` czyści też magazyn cache (przy pierwszym
wdrożeniu tabela cache powstaje dopiero w migracjach), a na końcu skrypt buduje od nowa `config:cache`, `route:cache`
i `view:cache` i restartuje workery kolejki (`queue:restart`).

Artisan czyści tylko cache CLI. PHP-FPM z opcache bez sprawdzania zmian plików (`opcache.validate_timestamps=0`) dalej
serwuje stary kod i stary plik tras — objaw to np. 404 na trasie, którą `route:list` pokazuje. Wtedy w konfiguracji
projektu ustaw `DEPLOY_RELOAD` (serwer) i `PREPRODUCTION_RELOAD` (przed-produkcja): polecenie powłoki uruchamiane na
końcu wdrożenia, np. `sudo systemctl reload php8.4-fpm` (konto deployu potrzebuje do niego uprawnień) albo polecenie
panelu hostingu. Błąd polecenia zatrzymuje wdrożenie z komunikatem.

### Plik instalacji projektu

Gdy obok konfiguracji projektu (`<projekt>.env`, niżej) leży `<projekt>.json` (format z [instalacja.md](instalacja.md):
konta, role, uprawnienia stref — np. z prawdziwymi adresami personelu, więc poza repozytorium), deploy kopiuje go do
przed-produkcji i wysyła na serwer (`scp`) jako `storage/app/<projekt>.install.json` (zawartość `storage/app/` jest poza
gitem, prawa `600`). `remote.sh` po migracjach uruchamia `php artisan polygon:organizations:seed` (brakujące typy jednostek i organizacja hero, idempotentnie) i `php artisan polygon:install` z plikami z `POLYGON_INSTALL_FILES`
w `.env` i tym plikiem (`DEPLOY_INSTALL_FILE`), bez wpisywania go do `.env`. Instalacja uruchamia się przy każdym
wdrożeniu (także bez pliku projektu), więc nowe uprawnienia i role z plików paczek trafiają do bazy bez ręcznego seeda;
jest idempotentna — tworzy tylko brakujące uprawnienia, role i konta, a istniejącym kontom niczego nie odbiera. Słowników
deploy nie seeduje (pierwsza instalacja: `php artisan db:seed --force`).

Błąd przed-produkcji zatrzymuje wdrożenie. Na serwerze musi istnieć klon repozytorium z `.env.production`, który skrypt kopiuje jako `.env` (APP_KEY serwera zostaje, gdy plik go nie podaje). Konfiguracja projektu (ignorowana przez git, wzór `resources/deploy/deploy-vendor.env.example`) leży w repozytorium projektu w jednym z trzech układów, sprawdzanych w tej kolejności, a plik instalacji `<projekt>.json` deploy bierze z tego samego katalogu co `.env`:

- katalog projektu: `infrastructure/deploy/vendors/<projekt>/<projekt>.env` (i `<projekt>.json`); w katalogu mogą leżeć inne pliki projektu, deploy ich nie wysyła;
- układ płaski: `infrastructure/deploy/vendors/<projekt>.env` (i `<projekt>.json`);
- inny podkatalog: `infrastructure/deploy/vendors/<katalog>/<projekt>.env` — np. projekt po zmianie nazwy zostaje w dotychczasowym katalogu. Taki plik może być tylko w jednym podkatalogu (dwa to błąd), a każdy `*.env` w podkatalogu jest na liście projektów, więc stare pliki odłóż głębiej (np. `<katalog>/archiwum/`).

### Baza od nowa (`--fresh`)

`vendor/bin/deploy <projekt> --fresh` wdraża jak zwykle, ale zamiast migracji, seedera typów jednostek i
`polygon:install` odtwarza bazę każdego wdrażanego środowiska od nowa: `php artisan migrate:fresh --force` (**usuwa
wszystkie tabele i dane**: konta z PIN-ami, zaufane urządzenia, organizacje i wszystko, co dodano w aplikacji), potem
`php artisan db:seed --force` z tymi samymi plikami instalacji (słowniki, typy jednostek, organizacja hero, pliki
instalacji paczek i projektu, seedery paczek). `remote.sh` dostaje `DEPLOY_FRESH=1`.

- Każde środowisko pyta osobno: przed-produkcja przed zbudowaniem manifestu, produkcja po decyzji o produkcji — także
  z `--production`. Bez terminala odpowiedź to „nie”.
- Brak zgody dla przed-produkcji przerywa wdrożenie, zanim cokolwiek się zmieni; brak zgody dla produkcji zostawia ją
  bez zmian (przed-produkcja jest już odtworzona).
- `--dry-run --fresh` tylko opisuje plan, o nic nie pyta.
- Konta z plików instalacji powstają od nowa — ich właściciele ustawiają PIN przy pierwszym logowaniu.

```bash
composer deploy -- <projekt> --fresh --no-production   # tylko przed-produkcja od nowa
composer deploy -- <projekt> --fresh --production      # obie bazy od nowa (dwa potwierdzenia)
```

### Środowisko serwera (`.env.production`)

Wzorcem środowiska serwera jest plik na komputerze deweloperskim, w katalogu projektu obok konfiguracji wdrożenia:
`infrastructure/deploy/vendors/<projekt>/<projekt>.env.production` (przed-produkcja:
`<projekt>.env.local`; poza repozytorium, z sekretami). Zmianę środowiska (np. `<STREFA>_SLUG`, `QUEUE_CONNECTION`, poczta)
wprowadza się w tym pliku — deploy przy każdym wdrożeniu produkcji wysyła go (`scp`, treść nie trafia na wyjście) jako
`.env.production` do `DEPLOY_PATH`, a `remote.sh` ustawia mu uprawnienia 600 i kopiuje go jako `.env` (APP_KEY serwera
zostaje, gdy plik go nie podaje — ten sam klucz wraca też do `.env.production` na serwerze, żeby oba pliki były
spójne: Laravel wczytuje `.env.<APP_ENV>` zamiast `.env`, gdy taki plik istnieje i `APP_ENV` jest już znany, co
zachodzi przy drugim boocie aplikacji w tym samym procesie — `php artisan config:cache` tak robi — więc pusty
`APP_KEY` we wzorcu kasowałby prawdziwy klucz w pamięci tego drugiego bootu, a `config:cache` zapisałby to do
cache'u). Zmiana wpisana tylko w `.env` na serwerze zniknie więc przy najbliższym wdrożeniu.
Bez wzorca deploy nic nie wysyła i skrypt bierze `.env.production` leżący na serwerze. Przed-produkcja dostaje tak samo
wzorzec `<projekt>.env.local` (kopiowany lokalnie); bez niego jej `.env` zostaje bez zmian.

Zasady bezpieczeństwa plików środowiska: każde środowisko (lokalne, przed-produkcja, produkcja) ma własny `APP_KEY` —
klucz szyfruje dane osobowe i sesje, więc kopia produkcyjnego na komputerze deweloperskim odsłania produkcję;
produkcja ma `APP_DEBUG=false`, `LOG_LEVEL=warning` (albo wyżej) i `SESSION_ENCRYPT=true` (po włączeniu na działającym
serwerze dotychczasowe sesje wygasają raz). Klucz HMAC, zaufane proxy, maskowanie błędów i pułapki na boty
(`POLYGON_HMAC_KEY`, `POLYGON_TRUSTED_PROXIES`, `POLYGON_MASK_ERRORS`, `POLYGON_HONEYPOT_*`):
[strefy.md → „Bezpieczeństwo żądań”](strefy.md#bezpieczeństwo-żądań).

### Kolejka i worker

Maile logowania i bezpieczeństwa stref (kod logowania `Auth\SignIn\IssueSignInCode`, kod odzyskania PIN-u, zmiana
PIN-u, blokada konta, nowe zaufane urządzenie) idą przez kolejkę. Z `QUEUE_CONNECTION=database` (produkcja) zadania
czekają w tabeli `jobs`, dopóki nie wykona ich worker — **deploy workera nie uruchamia**. Bez niego maile nie wychodzą,
a `jobs` rośnie. Na serwerze bez supervisora worker uruchamia cron — przez skrypt crona projektu (niżej).

### Cron

Serwer ma jeden wpis crona na projekt: `vendor/bin/polygon-cron` (`bin/polygon-cron` tej paczki), co minutę, ścieżkami
bezwzględnymi:

```cron
* * * * * cd /home/<konto>/<katalog-aplikacji> && PHP_BIN=/usr/local/bin/php84 vendor/bin/polygon-cron >> /dev/null 2>&1
```

Skrypt uruchamia równolegle i czeka na koniec:
- `artisan schedule:run` — harmonogram (nocna synchronizacja z Fakturownią `polygon:invoicing:sync`, sprzątanie
  logowań i inne zadania paczek);
- `artisan queue:work --stop-when-empty --max-time=55` — worker kolejki, tylko gdy `QUEUE_CONNECTION` w `.env` nie
  jest `sync`; jeden naraz (`flock` z blokadą w `storage/framework`).

Błędy zadań (z kodem wyjścia i wyjściem polecenia) trafiają do `storage/logs/cron.log`; poprawne przebiegi nic nie
logują. Sprawdzenie bez uruchamiania: `vendor/bin/polygon-cron --dry-run` w katalogu aplikacji. Nowe zadanie serwera
dopisuje się w skrypcie (funkcja `task_*` i jej wywołanie) — wpis crona zostaje ten sam, a serwer dostaje zmianę
z wdrożeniem paczki.

- Cron ma ubogi `PATH`: podaj pełną ścieżkę PHP w `PHP_BIN` (`command -v php84` na serwerze) i katalogu aplikacji
  (bez `~`). Wpis dodaje się przez `crontab -e` użytkownika aplikacji albo w panelu hostingu.

#### Uruchomienie na serwerze (raz, po wdrożeniu wersji ze skryptem)

Po `ssh` na serwer, jako użytkownik aplikacji, w katalogu aplikacji (`DEPLOY_PATH`):

1. Ścieżki do wpisu crona:

   ```bash
   pwd                                   # katalog aplikacji
   command -v php84 || command -v php    # pełna ścieżka PHP
   ```

2. Próba bez wykonywania zadań — powinna wypisać `[schedule]` i (przy `QUEUE_CONNECTION=database`) `[queue]`:

   ```bash
   PHP_BIN=/usr/local/bin/php84 vendor/bin/polygon-cron --dry-run
   ```

3. Wpis crona — `crontab -e`, ścieżki z punktu 1. Wcześniejsze wpisy `schedule:run` i `queue:work` tego projektu
   **usuń** — skrypt je zastępuje, a zostawione uruchomiłyby drugi worker:

   ```cron
   * * * * * cd /home/<konto>/<katalog-aplikacji> && PHP_BIN=/usr/local/bin/php84 vendor/bin/polygon-cron >> /dev/null 2>&1
   ```

4. Sprawdzenie po 2–3 minutach:

   ```bash
   crontab -l                                  # jeden wpis polygon-cron dla projektu
   php84 artisan schedule:list                 # m.in. polygon:invoicing:sync o 30 2 * * *
   cat storage/logs/cron.log 2>/dev/null       # brak pliku albo pusty = zadania bez błędów
   php84 artisan tinker --execute 'echo DB::table("jobs")->count(), " / ", DB::table("failed_jobs")->count();'
   ```

   Liczba czekających zadań (`jobs`) spada do 0 w ciągu minuty — worker działa.

5. Konto Fakturowni (gdy projekt ma strefę z fakturami): w Ustawieniach → Organizacja → „Fakturownia” zaznacz
   synchronizację automatyczną, zapisz i kliknij „Synchronizuj teraz”; przy kolejce `database` wynik pojawia się
   w raporcie karty po wykonaniu zadania przez worker (do minuty).

Kolejne wdrożenia nie wymagają zmian w cronie — nowe zadania przychodzą w nowej wersji skryptu.
- Kod logowania dochodzi wtedy z opóźnieniem do minuty. Z `QUEUE_CONNECTION=sync` (przed-produkcja) mail wychodzi
  w żądaniu, bez workera, ale odpowiedź logowania trwa dłużej dla istniejącego konta niż dla nieznanego adresu.
- Diagnoza: `php artisan tinker --execute 'echo DB::table("jobs")->count(), " / ", DB::table("failed_jobs")->count();'`
  (zadania czekające / nieudane), `php artisan queue:work --once -v` (jedno zadanie ręcznie, z błędem SMTP na ekranie).
  Zadania z poprzednim `APP_KEY` (`ShouldBeEncrypted`) nie dadzą się odszyfrować — usuń je `php artisan queue:clear`.

## Instalacja w projekcie

1. W `composer.json` projektu dodaj repozytorium `path` (`../packages/simplysmart/polygon`, symlink) i zainstaluj paczkę: `composer require --dev simplysmart/polygon:@dev`.
2. Dodaj do `.gitignore` projektu:

   ```gitignore
   /infrastructure/deploy/vendors/*
   !/infrastructure/deploy/vendors/README.md
   /composer.deploy.json
   /composer.deploy.lock
   ```

3. Opcjonalnie dodaj skrypty do `composer.json` projektu:

   ```json
   "release": "@php vendor/bin/version-release",
   "deploy": ["Composer\\Config::disableProcessTimeout", "@php vendor/bin/deploy"]
   ```

Na serwerach (`composer install --no-dev`) paczki nie ma i nie jest potrzebna: `remote.sh` trafia tam przez standardowe wejście `ssh … bash -s`.

## Testy i analiza (w katalogu paczki)

```bash
composer install
composer test      # PHPUnit
composer analyse   # PHPStan, poziom max
composer lint      # Pint
composer check     # wszystkie trzy; projekt uruchamia go przez `vendor/bin/package-check` (niżej)
```

## Bramki paczek w projekcie (`vendor/bin/package-check`)

Każda paczka jest sprawdzana osobno: jej `composer check` (gdy go definiuje) i jej testy integracyjne
(domyślnie `vendor/simplysmart/<paczka>/tests/Integration`, `php artisan test` z katalogu projektu). Co sprawdzać,
paczka określa sama w `composer.json`:

```json
"extra": {"simplysmart": {"deploy": {"check": true, "tests": ["tests/Integration/Landing", "tests/Integration/Zone"]}}}
```

`check: false` pomija jej `composer check`, `tests` zastępuje domyślny katalog listą ścieżek względem paczki (`[]` — bez
testów integracyjnych; nieistniejąca ścieżka jest pomijana). Projekt nie zbiera testów
paczek w jeden zestaw PHPUnit, więc błąd zawsze wskazuje paczkę, a pierwsza nieudana bramka zatrzymuje polecenie.

```bash
vendor/bin/package-check            # wszystkie paczki (composer check:packages projektu)
vendor/bin/package-check <projekt>  # paczka simplysmart/<projekt> i paczki, z których korzysta
vendor/bin/package-check <projekt> --changed  # tylko paczki zmienione od ostatnich udanych bramek (deploy)
```

Z projektem sprawdza tylko paczkę `simplysmart/<projekt>` i jej zależności simplysmart z `require` (także pośrednie),
w kolejności zależności — wdrożenie paczki bazowej nie uruchamia testów paczek, które z niej korzystają, a wdrożenie
paczki aplikacji testuje też paczkę bazową. Projekt, którego nazwa nie jest paczką (np. konfiguracja nazwana od klienta),
wskazuje swoje paczki w konfiguracji wdrożenia: `DEPLOY_PACKAGES=<paczka>[, <paczka>]` — bez tego sprawdza wszystkie.
`composer deploy -- <projekt>` uruchamia najpierw bramki samego projektu (`check:project`), potem
`package-check --changed <projekt>` (inne opcje deploy są pomijane), a dopiero potem `vendor/bin/deploy`.

Z `--changed` paczka, której bramki przeszły już dla jej bieżącego commitu, jest pomijana — rewizje zapisuje lokalny
plik `infrastructure/deploy/package-check.json` (poza repozytorium). Zmieniona paczka sprawdza też paczki, które z niej
korzystają (zmiana polygonu testuje paczkę projektu, zmiana tylko paczki projektu — już nie polygon). Paczka
z niezacommitowanymi zmianami albo bez repozytorium git jest sprawdzana zawsze i nie trafia do pliku. Pełne bramki bez
pomijania: `composer check:packages -- <projekt>` albo usunięcie pliku.

Przed commitem w paczce wystarczą testy obejmujące zmianę (`composer test -- <pliki>`), pełny `check` uruchamia deploy projektu.

Testy nie używają sieci ani prawdziwego gita. Procesy zastępuje atrapa (`tests/Deploy/Support/FakeProcessRunner`), a pliki leżą w katalogach tymczasowych. Wyjątkiem jest `SystemProcessRunnerTest`, który uruchamia `sh`.
