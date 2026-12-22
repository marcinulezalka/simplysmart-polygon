# Changelog

Format oparty na [Keep a Changelog](https://keepachangelog.com/pl/1.1.0/).

## [Unreleased]

### Removed

- Mechanizm release/deploy (`Deploy\*`, `bin/{deploy,composer-private,package-check,version-release}`,
  `docs/deploy.md`, `src/resources/deploy/`) wydzielony do nowej paczki `simplysmart/deploy` — w pełni wolny od
  Laravela i od reszty polygonu, więc przenosiny są czystym wydzieleniem bez zmiany zachowania. Polecenia
  `vendor/bin/version-release`, `vendor/bin/deploy`, `vendor/bin/composer-private` dalej działają w projekcie, teraz
  z `simplysmart/deploy`. `bin/polygon-cron` (runtime crona już wdrożonej aplikacji) zostaje w polygon.

### Changed

- `View\ApplicationVersion`: odczyt najnowszej wersji z CHANGELOG.md przestał korzystać z `Deploy\Release\Changelog`
  (usunięty stąd) — sam szuka pierwszego nagłówka „## [x.y.z]” (`latestRelease()`, publiczna, testowana wprost),
  bez zależności od `simplysmart/deploy`, którego produkcja nigdy nie instaluje.

### Added

- `Enums\ColorTheme`: osiem nowych wartości palety motywu (`isPalette()`) — bazowa `monochrome` (własny motyw Material
  Design 3, `resources/scss/polygon/monochrome/theme.scss`, działa w całym polygonie) i siedem palet marki
  (`moderngrad`, `cloud-neon`, `blue-acid`, `acid-lime`, `night-purple`, `sapphire-tension`, `ocean-steward` —
  `swatches()`, CSS tylko w `simplysmart/simplo`, poza polygonem bez efektu wizualnego). Nowa trzecia grupa
  „Paleta” w oknie „Dostępność” (prelaunch/partials/header.blade.php, resources/js/accessibility-menu.js), obok
  istniejącego trybu jasny/ciemny/auto i kontrastu WCAG.
- `Theme\ThemeDefaults` i sekcja `"theme"` plików instalacji (`{"default": "monochrome", "show_switcher": true}`,
  `Install\InstallTheme`, `Install\ThemeInstaller`): domyślny motyw instalacji i widoczność przełącznika palety,
  zapisane w `json_default_settings.theme` organizacji hero; kilka plików z sekcją `theme` — wygrywa ostatni
  połączony. `View\ColorThemePreference::current()` wraca do tego domyślnego motywu zamiast do `ColorTheme::Auto`,
  gdy nie ma ciasteczka ani wyglądu konta.
- `Documentation\Contracts\DocumentationPageLoader` i `DocumentationExampleRenderer`: silnik renderujący Wiki/Docs/
  Preview (`MarkdownRenderer`, `PreviewExample`, `league/commonmark`) wydzielony do nowej paczki `simplysmart/wiki`
  (`require-dev`, nigdy na produkcji) — polygon zachowuje trasy, kontroler, widoki i rejestr źródeł, a bez `wiki`
  domyślnie serwuje artefakt wyeksportowany komendą `wiki:export` (`Documentation\StaticPageLoader`,
  `docs-static/<system>/<strona>.json`; `NullExampleRenderer` dla przykładów Preview, które wymagają żywego
  renderowania). Szczegóły: `docs/dokumentacja.md`.
- `Documentation\DocumentationSources::all()`: każde zarejestrowane źródło niezależnie od strefy, do użytku przez
  `wiki:export`.
- `Mail\Imap\ImapMessage::$toEmails`: adresy nagłówka `To` wiadomości (dotąd pomijane), obok nadawcy i tematu — klient
  IMAP czyta je przez `DirectoryTree\ImapEngine\MessageInterface::to()`. Umożliwia paczkom filtrowanie importu poczty
  po adresie odbiorcy, gdy jedna skrzynka obsługuje kilka aliasów.
- `Mail\Rules\MatchesMailboxRules`: wspólny mechanizm reguł filtra skrzynki dla paczek (`MailboxRuleField` — nadawca,
  temat, odbiorca; `MailboxRuleMode` — biała lista `Include` albo czarna lista `Exclude`, która zawsze wygrywa).
  Polygon dostaje gotową listę `MailboxRule` (DTO); przechowywanie reguł i pojęcie ich aktywności zostaje w paczce
  (tak jak skrzynka IMAP sama w sobie — `board_mailboxes`, `aptis_mailbox_accounts`).
- `vendor/bin/deploy`: `EnvKeyCheck` sprawdza `APP_KEY` i `POLYGON_HMAC_KEY` w każdym wzorcu środowiska projektu,
  który istnieje (`<projekt>.env.local`, `<projekt>.env.production`) — pusty klucz pyta osobno, w każdym pliku
  osobno (cztery pytania najwyżej); bez terminala albo bez zgody (domyślnie) plik zostaje bez zmian, ze zgodą
  dopisuje losowy klucz wprost do pliku, nigdy go nie wypisując. Pominięty, gdy `--dry-run`. Pytanie o pusty
  `APP_KEY` wzorca produkcji ostrzega, że to zwykle zamierzone (serwer zachowuje swój działający klucz — `docs/deploy.md`
  → „Środowisko serwera”), a o pusty `POLYGON_HMAC_KEY` — że to bezpieczny stan domyślny i zmiana na bazie z kontami
  jest nieodwracalna.
- `php artisan polygon:security:hmac-key [--force]`: zapisuje nowy `POLYGON_HMAC_KEY` prosto do `.env`, bez
  wypisywania go (jak `board:vault:key`). Bez istniejącego klucza — zapisuje; z istniejącym — odmawia, chyba że
  `--force` (zmiana na bazie z kontami unieważnia bezpowrotnie indeksy ślepe, kody logowania w drodze i zaufane
  urządzenia — polygon nie ma jeszcze komendy, która by je przeliczyła).
- Skaner dokumentów kamerą stacji (`<x-polygon::scanner>`): przycisk „Kamera” pokazuje w tym samym miejscu (nie w
  oknie modalnym) podgląd zatwierdzonej kamery bieżącej stacji, kadrowany do proporcji kartki A4 (jak wizjer
  w telefonie), zdjęcia kolejnych stron (przycięte tak samo, obrót, usuwanie) i „Zapisz PDF”; „Plik” zamyka kamerę
  i wraca do widoku sprzed otwarcia. Opcjonalny `data-swap="<selektor>"` chowa na ten czas wskazany element strefy
  (np. jej strefę upuszczania plików) i przywraca go po zamknięciu. Serwer składa strony w jeden PDF A4
  (barryvdh/laravel-dompdf, trasa `account.scanner`, limity `SCANNER_MAX_PAGES` i `SCANNER_MAX_PAGE_KB`), a strona
  dostaje plik w zdarzeniu `pg-scanner:pdf` (docs/strefy.md → „Skaner dokumentów”). Bez zatwierdzonej kamery skaner
  się nie uruchamia. Opcjonalny prop `qr`: gdy przeglądarka ma Shape Detection API, skaner co pół sekundy sprawdza
  kadr kamery i pierwszy odczytany kod QR nadaje nazwę zapisywanemu PDF-owi (aż do zamknięcia kamery).
- Stacje i urządzenia peryferyjne: zaufane urządzenie konta (komputer albo telefon) jest stacją, do której konto
  zgłasza kamerę (z identyfikatorem z przeglądarki), skaner albo drukarkę — tabela `<strefa>_trusted_peripherals`
  w każdej strefie (migracja dodaje ją strefom założonym wcześniej), zatwierdzanie uprawnieniem `peripherals.approve`
  w organizacji zgłoszenia (w strefie polygon tylko hero), usuwanie przez zgłaszającego albo zatwierdzającego,
  sekcja na stronie bezpieczeństwa (docs/strefy.md → „Stacje i urządzenia peryferyjne”).
- Zadania konta (`AccountTasks`): opcjonalny rodzaj zadania (`Enums\TaskKind` — zwykłe / poprawka / błąd, plakietka
  obok stanu na liście zadań panelu) i dane formularza strony w chwili zgłoszenia (para nazwa/wartość, rozwijane pod
  adresem strony zgłoszenia), w `json_attributes` bez nowych kolumn tabeli.
- Wspólny silnik synchronizacji słowników ze źródeł zewnętrznych (`DictionarySync`, tabela `dictionary_syncs`): jeden
  przebieg naraz na słownik, stan, inicjator, wynik (dodane / zmienione / wycofane) albo błąd, zapis paczkami z sumą
  kontrolną i wycofaniem zamiast usuwania (docs/baza-danych.md §26). Zatwierdzona prośba strefy o aktualizację takiego
  słownika zapisuje przebieg z kontem i strefą prośby.
- Rejestr Produktów Leczniczych: produkty i opakowania z raportu XML rejestry.ezdrowie.gov.pl, zakładka „Leki (RPL)”
  w słownikach panelu (wyszukiwanie po nazwie, substancji, ATC, GTIN; „Synchronizuj teraz”), komenda
  `polygon:medicinal-products:sync` i cotygodniowy harmonogram; strefy proszą o aktualizację przez prośby słowników.
  Lista pomija pozwolenia przeterminowane i zawieszone niezależnie od filtru stanu
  (`MedicinalProductList::whereNotExpired()`) i pokazuje kolumnę numeru i ważności pozwolenia oraz realne wielkości
  opakowań zamiast samej ich liczby — bez tego kilka wpisów tej samej nazwy wyglądało identycznie.
- Favicon strefy `polygon` (`Theme\FaviconAssets`): błyskawica na zaokrąglonym kwadracie w kolorze marki — SVG,
  PNG 32 px i ikona ekranu głównego iOS, dołączone w layoutach logowania i panelu.
- `Contracts\ParallelZoneLogin::user()` (`Zones\ZoneSessionPeek`): konto zalogowane w ciasteczku sesji innej strefy,
  odczytane bez dotykania sesji ani guarda bieżącego żądania — dla akcji strefy A dostępnych tylko kontu zalogowanemu
  równolegle w strefie B (np. zgłoszenie zadania z pływającego panelu aptis do panelu polygon).
- Słownik ICD-10 przeniesiony z aptis do polygon, analogicznie do RPL: zasób FHIR Centrum e-Zdrowia
  (`isus.ezdrowie.gov.pl/smpl/ValueSet-PLICD10.json`, certyfikat klienta mTLS na poziomie uzgadniania TLS), zakładka
  „ICD-10” w słownikach panelu (lista, wyszukiwanie, import pliku z odnośnikiem do wyszukiwarki ICD-10 w Rejestrze
  Systemów Kodowania Centrum e-Zdrowia — rsk3.ezdrowie.gov.pl, skąd pobrać kody do pliku, „Synchronizuj teraz”),
  komenda `polygon:icd:sync` i cotygodniowy harmonogram; strefy proszą o aktualizację przez prośby słowników tak
  jak przy RPL. Import przyjmuje wprost eksport wyszukiwarki RSK3 — ZIP albo sam XML, bez rozpakowywania i bez
  ręcznego przepisywania do CSV (`Icd\IcdImporter`, drzewo `<node code>` czytane strumieniowo jak RplXmlReport),
  obok dotychczasowego własnego pliku CSV; plik z udanego importu zostaje w `Icd\IcdArchive`
  (`polygon/icd10-imports/` na dysku `local`) do późniejszej weryfikacji. Gdy FHIR jest niedostępny albo zwróci
  zasób bez kodów, „Synchronizuj teraz” sięga automatycznie po rezerwowe źródło — ten sam eksport wyszukiwarki
  RSK3, ale przez jej wewnętrzne API (`Icd\RskFileSource`, bez certyfikatu klienta), pobierając tylko najnowszy,
  jeszcze nie zaimportowany plik (po dacie w nazwie); źródło ostatniego przebiegu (API/plik) zapisane
  (`dictionary_syncs.source`) i pokazane pod statusem. Osobny przycisk „Sprawdź połączenie z API” — szybki test
  FHIR bez kolejki, czysto diagnostyczny.
- Paczki pominięte we wdrożeniu: klucz `DEPLOY_WITHOUT` konfiguracji projektu (i `composer-private --deploy
  --without=`) usuwa wskazane paczki z manifestu wdrożeniowego, więc przed-produkcja i serwer ich nie instalują — jeden
  projekt wdraża się na serwer bez paczek innych serwisów (docs/deploy.md → „Manifest wdrożeniowy”).
- Autor wersji dokumentu prawnego: publikacja z panelu ustawień zapisuje imię i nazwisko publikującego konta
  (`LegalDocument::publishedBy()`, `LegalDocuments::publish(..., $publishedBy)`), żeby strony dokumentów mogły je pokazać.

- `CurrentAccount::requireOf($class)`: konto strefy z modelem danej klasy, inaczej 403 — jedno miejsce zawężenia
  konta dla kontekstów stref w paczkach (docs/strefy.md → „Konto strefy”).
- Wdrożenie sprawdza tylko zmiany: `package-check --changed` (krok `composer deploy`) pomija paczkę, której bramki
  przeszły już dla jej bieżącego commitu (lokalny `infrastructure/deploy/package-check.json`), a zmieniona paczka
  sprawdza też paczki, które z niej korzystają. Paczka określa swoje bramki w `extra.simplysmart.deploy` (`check`,
  `tests` — ścieżki testów integracyjnych), a projekt bez własnej paczki wskazuje paczki w `DEPLOY_PACKAGES`.
- Publikacje paczek przy wdrożeniu: polecenia artisana z `extra.simplysmart.deploy.artisan` paczek wdrażanego projektu
  uruchamiane na serwerze po instalacji, przed odświeżeniem cache widoków (`DEPLOY_ARTISAN` w `remote.sh`).
- Deploy publikuje środowiska ze wzorców obok konfiguracji: `<projekt>.env.production` wysyła na serwer, a
  `<projekt>.env.local` kopiuje do przed-produkcji — oba jako `.env.production` (uprawnienia 600), z którego `remote.sh`
  tworzy `.env`; bez wzorca zachowanie jak dotąd.
- Kanał zgłoszeń sygnalistów dla każdej organizacji (docs/baza-danych.md §25):
  - Publiczny formularz `/polygon/sygnalista/{organizacja}` przyjmuje zgłoszenia, także anonimowe, i daje kod sprawy
    pokazany raz. Pod tym kodem sygnalista widzi stan, informację zwrotną i wiadomości.
  - Treści są szyfrowane.
  - Rejestr w panelu widzi tylko rola `whistleblowing` w organizacji, z terminami 7 dni i 3 miesiące, wiadomościami,
    działaniami następczymi i zamknięciem.
  - Zgłoszenia są usuwane 3 lata po roku zamknięcia, razem z historią (`polygon:whistleblowing:prune`).
  - Nowa rola `whistleblowing` i uprawnienie `whistleblowing.manage`; właściciel go nie ma.
- Korekty częściowe: `IssueInvoice::correctPartially()` z `CorrectionLine` (pozycja, ilość i kwota brutto)
  i `remaining()`. Fakturę można korygować kilka razy, aż zejdzie do zera. Pozycje korekty pamiętają stan sprzed
  korekty (`invoice_items.before_quantity`, `before_gross`), z którego powstaje treść „przed” i „po” w Fakturowni.
- Faktury od cen brutto: `InvoiceItemData::gross()` i `InvoiceAmounts::ofGross()`. Netto wylicza się z brutto, więc
  suma faktury równa się zapłaconej kwocie, a Fakturownia dostaje ceny brutto (`keep_gross`). Nowe kolumny:
  `invoices.prices_gross` i `invoice_items.unit_price_gross`.
- Faktury korygujące do zera: `IssueInvoice::correct()` i rodzaj `correction`. Korekta wskazuje fakturę korygowaną
  i przyczynę (`corrected_invoice_id`, `correction_reason`, `invoice_items.corrected_item_id`). Do Fakturowni idzie
  jako korekta z treścią przed i po, po wysłaniu faktury korygowanej.

- Wdrożenie tworzy link dysku publicznego (`php artisan storage:link`) po assetach paczek, tylko gdy brak
  `public/storage` — pliki z dysku `public` (np. zdjęcia produktów) są dostępne pod `/storage` bez ręcznego kroku.
- Publiczna witryna Polygon tylko na wdrożeniu simplysmart.pl (`POLYGON_PUBLIC_SITE=true`, domyślnie wyłączona,
  `Http\Middleware\RequirePublicSite`): na pozostałych wdrożeniach `/polygon` prowadzi do logowania panelu, a zapis
  ze strony startowej, jej polityki prywatności i cookies oraz artykuły `/artykuly` zwracają 404.
- Wspólny odbiór poczty IMAP (`Contracts\ImapClient` → `Mail\Imap\ImapEngineClient`, nowa zależność
  `directorytree/imapengine-laravel` ^1.3, docs/baza-danych.md §22): połączenie zawsze szyfrowane (SSL albo STARTTLS)
  z weryfikacją certyfikatu, tylko z hostem publicznym, HTML zamieniany na czysty tekst (`Mail\Imap\HtmlText`),
  wiadomości bez oznaczania jako przeczytane, przenoszenie przetworzonych do folderu archiwum, błędy bez treści maili
  (`Mail\Imap\ImapUnavailable`, lang `imap.*`). `MailEncryption::options(allowNone: false)` — lista bez „bez szyfrowania”.
- Wspólna skrzynka IMAP paczek: bazowy model `Models\ImapMailbox` (pola połączenia, hasło szyfrowane i zawsze ukryte,
  `imapSettings()`), walidacja formularza `Mail\Imap\ImapSettingsRules`, fixture testów
  `Tests\Fixtures\Mail\FakeImapClient` — paczki nie powielają pól, reguł ani klienta.
- Wspólna stopka publicznych stron (`<x-polygon::site-footer>`, `site-footer.scss`, lang `footer.*`) na stronie
  startowej, w dokumentach prawnych i w artykułach: mapa strony (strona główna, kategorie artykułów, dokumenty prawne),
  prawa autorskie i duży znak simplysmart przycięty od dołu. Leży warstwę pod treścią (`.pg-site-sheet`, co najmniej
  wysokość ekranu) i odsłania się przy przewijaniu na koniec; przy `prefers-reduced-motion` stoi zwyczajnie pod treścią.
- Publiczne artykuły `/artykuly/<tytuł>` (`polygon.articles.show`, docs/artykuly.md): bez logowania i ciasteczek,
  z podglądem linku, ikonami udostępniania (okno z adresem do skopiowania), LinkedIn, pobrania i druku PDF, hashtagami
  i nawigacją z lewej (kategorie, archiwum lat i miesięcy) oraz listy `/artykuly`, `/artykuly/kategoria/<slug>`
  i `/artykuly/archiwum/<rok>[/<miesiąc>]`. Polygon ma silnik (strony, trasy, style `ThemeAssets::ARTICLE`), a artykuły
  dostarczają paczki przez `Contracts\PublicArticle` i `Articles\ArticleRegistry`.
- Motyw Material Design 3 strefy `polygon` zamiast motywu Polygon: tokeny systemowe M3 `--md-sys-*` (role kolorów
  ze schematu tonal spot z koloru marki, kolory własne `success`, `warning`, `info`, skala typografii, kształty,
  elevation, stany, ruch) we wszystkich czterech trybach i komponenty M3 w `.pg-*` — przyciski (wypełniony, tonalny,
  z obrysem, tekstowy, uniesiony, destrukcyjny), przyciski z ikoną, FAB, przyciski segmentowe, karty, pola tekstowe
  z obrysem i unoszoną etykietą, checkbox, radio, przełącznik, chipy, odznaki, alerty, listy, tabele, zakładki, górny
  pasek, szuflada, nawigacja dolna, pasek nawigacji (rail), menu, okno dialogowe, postęp i snackbar
  (docs/assety.md → „Motyw Material Design”, Preview).
- Krój Roboto Flex (OFL) hostowany w paczce (`resources/fonts/roboto-flex`, latin i latin-ext) i `bin/theme-palette.mjs`
  — przeliczenie palety M3 narzędziem `@material/material-color-utilities` przy zmianie koloru marki.
- WCAG 2.2 w każdym trybie: test kontrastu wszystkich par rola i tło (AA, `wcag-contrast` AAA), obrys fokusu 3 px, cele
  dotyku 24 px (przyciski 48 px), `forced-colors`, `prefers-reduced-motion`, odnośnik „Przejdź do treści” i układ według
  klas okna M3 (Preview → Responsywność, WCAG 2.2).

- Panel zarządzania strefy `polygon` w Material Design 3 (docs/panel.md): layout `polygon::layouts.panel` z górnym
  paskiem i szufladą nawigacji (modalną poniżej 840 px), pulpit z kartami sekcji jako strona startowa po zalogowaniu
  (`Panel\PanelZoneHome` zamiast Docs), nawigacja według uprawnień tras (`Navigation\ZoneNavigation`, także dla stref
  paczek) i ikony `<x-polygon::icon>`.
- Sekcje panelu (docs/panel.md): „Słowniki” (kraje, języki i waluty z wyszukiwaniem i włączaniem, kursy walut z kursem
  ręcznym i pobraniem z NBP, święta z dniem wolnym ręcznym i pobraniem z Nager.Date, stawki VAT z dodaniem
  i zakończeniem), „Prośby o aktualizację” słowników (zatwierdzenie i odrzucenie) i „Dokumenty prawne” (szkic
  w każdym języku, publikacja wersji, lista wersji); komunikaty akcji i błędy walidacji w layoucie panelu.
- Edytor treści WYSIWYG `<x-polygon::rich-text>` (pasek formatowania M3, zapis w Markdown, oczyszczanie wklejanego
  HTML, pasek narzędzi WAI-ARIA, bez JS pole z Markdown) i `View\RichText::html()` — bezpieczny HTML z Markdown;
  treść dokumentów prawnych w panelu edytuje się w nim zamiast w polu Markdown.
- Sekcje panelu „Strefy i konta” (strefy z liczbą kont, konta strefy z wyszukiwaniem, usunięcie PIN-u, odblokowanie
  i wyłączenie konta — `Auth\AccountAdministration`) i „Administratorzy” (nowe konto z rolą, nadanie i odebranie roli
  przez `Permissions\RoleAssignment` bez eskalacji uprawnień, wpisy `role_assigned` i `role_revoked` w dzienniku
  bezpieczeństwa konta); `Zones\AccountZone`, `Permissions\PermissionCoverage`, wspólne stronicowanie list panelu.
- Sekcje panelu „Organizacje” (drzewo z liczbą członków, karta z danymi firmy i członkami wszystkich stref, zakładanie,
  zmiana danych i miejsca w drzewie bez cykli, wyłączenie i włączenie — `Organizations\OrganizationManagement`,
  `OrganizationForm`, `OrganizationData`) i „Dziennik zdarzeń” (zdarzenia kont wszystkich stref z filtrami strefy,
  kanału, typu i dat — `Queries\EventLog\AuditEvents`; indeks `account_events_created_at_index`).
- Sekcja panelu „Właściciele stref”: rejestr `Permissions\ZoneOwnerProvisioners`, kontrakt
  `Contracts\ZoneOwnerProvisioner` i `Permissions\DefaultOwnerProvisioner` (istniejące albo nowe konto, rola `owner`
  w organizacji albo w całej strefie, wpis `role_assigned` z aktorem); dziennik pokazuje etykietę roli zamiast klucza.
- Rejestr zgód na cookies: tabela `cookie_consents`, `Consent\ConsentRegistry` (bez IP, losowy identyfikator zgody
  z ciasteczka), zapis decyzji z paska zgody (`polygon.consent.record`), sekcja panelu „Zgody cookies” z podsumowaniem
  i wyszukiwaniem oraz codzienne czyszczenie `polygon:consent:prune` (`polygon.consent.retention_days`).
- Publiczne strony dokumentów prawnych w M3 (`polygon.legal.show`: bieżąca i wcześniejsze wersje, spis treści,
  lista wersji, „Zobacz także”; `Legal\LegalDocumentHtml`, `ThemeAssets::DOCUMENT`).
- Wyszukiwarka panelu (pole w górnym pasku, `polygon.search`): sekcje panelu, organizacje, administratorzy, kraje,
  języki i waluty w zakresach według uprawnień konta (`Panel\Search\PanelSearch`, `SearchScope`, `SearchSource`;
  `OrganizationList::search()`).
- Zadania konta: osobista lista TODO z kolejnymi numerami, stanami (`Enums\TaskStatus`), terminem i linkami do
  commitów (tabela `account_tasks`, `Tasks\AccountTasks`, `Queries\Tasks\AccountTaskList`, `Tasks\TaskOwner`) i sekcja
  panelu „Zadania”. Wymaga migracji.
- Członkowie organizacji w panelu: role członka w organizacji, dołączenie istniejącego konta dowolnej strefy po adresie
  e-mail i odłączenie razem z rolami w organizacji (`Organizations\OrganizationMemberChanges`).
- Sekcja „Typy jednostek” (dodanie z kodem z nazwy, zmiana, włączenie i wyłączenie —
  `Organizations\OrganizationUnitTypeManagement`, `OrganizationUnitTypeData`, `Queries\Organizations\OrganizationUnitTypeList`),
  typ jednostki w formularzu organizacji i ikony organizacji w `View\IconPaths`.
- Lista konfiguracji systemu na pulpicie panelu ze stanem zadań wyliczanym z danych (`Panel\Setup`).
- Profil konta (`account.profile`, ekran opcjonalny `ZoneView::Profile`, w panelu `polygon::account.profile`): imię
  i nazwisko oraz język interfejsu stosowany na ekranach po zalogowaniu (`Http\Middleware\ApplyAccountLocale`); awatar konta w górnym pasku
  panelu (`Profile\AccountProfile`, `Profile\AccountAvatar`, `Profile\AccountLocale`).
- Logo organizacji w mailach: wysłanie i podgląd na karcie organizacji w panelu (`Organizations\OrganizationLogo`,
  dziedziczone przez jednostki bez własnego logo) i `$mailLogo` w layoucie maila wysyłanego w imieniu organizacji
  (`ZoneMailable::forOrganization()`, `Mail\MailLogos`). Obrazy na prywatnym dysku przez `Files\PrivateImages`.
- Awatar konta w każdej strefie z logowaniem (`account.avatar`, `account.avatar.update`, `Profile\AccountAvatar`):
  inicjały, kolor etykiety i zdjęcie w `json_default_settings.avatar`; zdjęcie zaszyfrowane (`Files\EncryptedFiles`,
  dysk `POLYGON_ENCRYPTED_DISK`), podgląd tylko dla właściciela. Inicjały z `Support\Initials` (pierwsze i ostatnie słowo).
- Ustawienia konta (język, wygląd, awatar) w `json_default_settings`.
- Wygląd zapisany na koncie (`account.appearance`, `Profile\AccountAppearance`): tryb kolorów i rozmiar tekstu
  z przełączników panelu i dokumentacji albo z karty „Wygląd” profilu mają po zalogowaniu pierwszeństwo przed ciasteczkami.
- Pola dodatkowe rekordu: komponent `<x-polygon::attributes-editor>` (grupa, nazwa, wartość; dodawanie i usuwanie
  wierszy z obsługą fokusu, tryb tylko do odczytu) i `Attributes\CustomAttributes` (sekcje w `json_attributes.custom`
  modeli z `Contracts\HasJsonAttributes`); w panelu na karcie organizacji.
- Zakładka „Jednostki miar” w słownikach panelu: jednostki wybranego kraju z symbolem, nazwą, rodzajem, kodem UN/ECE
  i stanem (`Panel\DictionaryTab::MeasureUnits`).
- Zakładka „Tłumaczenia” w słownikach panelu: postęp i pobranie szablonów włączonych języków, eksport wszystkich języków
  w jednym pliku, pusty szablon nowego języka i przesłanie plików JSON (`Panel\Dictionaries\TranslationController`).
  `polygon:translations:import` przyjmuje też plik wielu języków (`Translation\TranslationDocuments`) i odrzuca kody
  języków spoza wzoru.
- `polygon:audit:prune` (codziennie): usuwa wpisy dziennika zdarzeń kont starsze niż `polygon.event_log.retention_days`
  (`POLYGON_EVENT_LOG_RETENTION_DAYS`, domyślnie 365 dni).
- `polygon:permissions:sync [--zone=] [--prune] [--force]`: uprawnienia i role stref według plików instalacji
  z przywracaniem usuniętych i raportem (albo miękkim usunięciem) wpisów spoza plików.
- Flagi krajów i języków: SVG flag-icons (MIT) w paczce, publiczna trasa `polygon.flags.show`
  (`/polygon/flagi/{kod}.svg`, długi cache) i komponent `<x-polygon::flag>` (Preview → Flagi); flagi w tabelach krajów
  i języków słowników panelu.
- Pułapki na boty (`polygon.honeypot`, domyślnie wyłączone, `Security\Honeypot`): fałszywe logowanie M3 pod adresami
  sprawdzanymi przez boty (bez sesji, prawdziwe trasy wygrywają), ukryte pole i zaszyfrowany czas wyświetlenia
  w formularzu logowania (`<x-polygon::honeypot />`), ban IP w cache (tylko hash adresu, biała lista CIDR, globalny
  `Http\Middleware\BlockBannedIps`), dziennik `honeypot` i komenda `polygon:honeypot:unban`.
- Maskowanie błędów (`polygon.security.mask_errors`, `Security\ErrorMasker`): 401, 403, 405, 419 i 429 jako zwykłe 404,
  domyślnie tylko na produkcji.

- Synchronizacja słowników z kursami tabeli A NBP i świętami Nager.Date (komendy
  `polygon:exchange-rates:sync` i `polygon:holidays:sync` w harmonogramie, kontrakty `ExchangeRateProvider`
  i `HolidayProvider`), kursy i dni wolne wpisywane ręcznie, prośby stref o aktualizację słowników
  (`dictionary_update_requests`, `Contracts\DictionaryUpdater`, zadanie w kolejce po zatwierdzeniu) i dokumenty
  prawne w wersjach (`legal_documents`, szkic i publikacja, pierwsze wersje polityki cookies, polityki prywatności
  i klauzuli RODO z szablonów — `polygon:legal:seed`, także w `DatabaseSeeder`) (docs/baza-danych.md §14, §23).
  Wymaga migracji; nowe zmienne `.env` są opcjonalne.

- `FreeSlots::blocksFrom()`: bloki grafiku ze slotami wykonawcy w jednostce obowiązujące od danego dnia, we wszystkich
  dniach tygodnia — do stałej zmiany długości slotu od wybranego dnia.
- Długość slotu w jednym dniu i przeliczenie kolejki (`Calendar\QueueRetiming`, tabela `resource_schedule_days`,
  `Models\ResourceScheduleDay`): wykonawca w jednostce dostaje na dany dzień inną długość slotu niż w grafiku, a jego
  rezerwacje tego dnia — nowe godziny według miejsca w kolejce; co nie mieści się w bloku, staje się nadliczbowe.
  Wolne terminy i kolejka nadliczbowych liczą się z długością dnia (`ResourceSchedule::slotMinutesOn()`;
  docs/baza-danych.md → §18 „Długość slotu w dniu”). Wymaga migracji.
- `QueueRetiming::retimeBlock()` (kolejka jednego bloku w dniu) i `retimeFuture()` z `forgetMatchingDays()` (stała zmiana
  długości slotu w grafiku z przeliczeniem kolejek wszystkich przyszłych dni, przed zapisem grafiku); `retimeFuture()`
  od wybranego dnia (`$from`) zachowuje dotychczasową długość w dniach wcześniejszych.
- Baza testów integracyjnych paczek stref `Tests\Support\ZonePackageTestCase`: zakładanie kont strefy (także z rolami
  w organizacjach) i logowanie przez ekrany strefy (kod, nadanie albo podanie PIN-u, nowa instalacja z zalogowanym
  kontem) — paczka strefy nie kopiuje już tych kroków do każdego testu (docs/strefy.md → „Testy paczki strefy”).
- Kontrakt `EventLog\SecurityEvent`: zdarzenie samo opisuje swój wpis w kanale bezpieczeństwa dziennika zdarzeń
  (strefa, konto, typ, wartości opisu, adres IP) — zdarzenia logowania i konta polygonu go implementują, a paczka strefy
  zapisuje własne zdarzenia bezpieczeństwa bez zmian w polygonie.

- Reguła `Rules\PublicHost` i `Security\PublicHost`: host podany przez użytkownika, z którym łączy się serwer (np.
  własna skrzynka IMAP/SMTP), musi być publiczny — bez localhost, sieci prywatnych, link-local, CGNAT i nazw, które się
  nie rozwiązują (ochrona przed SSRF; adresy z `Contracts\HostResolver`).
- `POLYGON_HMAC_KEY` — osobny klucz HMAC indeksów ślepych, kodów logowania i zaufanych urządzeń (pusty — jak dotąd
  `APP_KEY`), oraz `POLYGON_TRUSTED_PROXIES` — zaufane proxy/CDN, bez których za proxy limity logowania per IP są
  wspólne dla wszystkich (docs/strefy.md → „Bezpieczeństwo żądań”).

- `vendor/bin/deploy` znajduje konfigurację projektu także w dowolnym podkatalogu
  `infrastructure/deploy/vendors/<katalog>/<projekt>.env` (np. projekt po zmianie nazwy w dotychczasowym katalogu) — po
  katalogu projektu i układzie płaskim; ten sam plik w dwóch podkatalogach to błąd z obiema ścieżkami.
- Wycinek ikon `resources/icons/lucide.json` (`Icons\IconifyCollection`): dołączone `copyright` i `sparkles`, do
  plakietek informacyjnych przy okładkach artykułów.

### Changed

- Sekcja „Zadania” panelu od nowa w Material Design 3: pole dodania zadania w kontenerze, pasek stanów z liczbą zadań
  (odnośniki do grup), niewykonane zadania pogrupowane według stanu (w toku, do sprawdzenia, otwarte, zatrzymane)
  na liście M3 z okrągłym przełącznikiem wykonania, pigułkami (termin z wyróżnieniem „dziś” i „po terminie”, rodzaj,
  osoby, strona zgłoszenia, repozytorium), linkami do commitów i głównym działaniem zależnym od stanu; zatrzymanie,
  przerwanie, zakończenie bez wykonania i oznaczenie jako usunięte w menu „więcej” (bez JS jako `<details>`, z JS
  zamykane kliknięciem obok i Escape). Na telefonie treść wiersza na całą szerokość pod nazwą. Nowe ikony
  `more-vert`, `calendar`, `play`, `pause`, `send`, `commit`, `chevron-down` (`View\IconPaths`).

- `Mail\NoreplySmtp` składa mailer SMTP nadawcy „noreply” w jednym miejscu dla `Mail\OrganizationMailer`
  i `Mail\SmtpNoreplyMailer` (wcześniej ta sama konfiguracja w obu); `Navigation\ZoneNavigation::grouped()` grupuje
  widoczne pozycje menu strefy etykietą grupy (paski boczne stref bez własnej pętli).
- Strona startowa Polygon (`polygon.home`) na start: licznik do 100% (wszystkie etapy ukończone), a formularz zapisu
  po pęknięciu błyskawicy zostaje na miejscu — bez paska odliczania i bez powrotu do animacji. Formularz zapisu zamiast
  checkboxów brakujących aplikacji (usunięty `Prelaunch\PrelaunchApp`) ma jedno opcjonalne pole „Branża” (`industry`,
  do 120 znaków), przekazywane w mailu `Mail\PrelaunchSignUpMail`; polityka prywatności opisuje nazwę branży zamiast
  aplikacji. Nagłówek formularza: „Zamów wdrożenie” zamiast „Zapisz się na start”.
- Panel na telefonie: tabele układają wiersze w karty „etykieta — wartość” (`resources/js/responsive-tables.js`) zamiast
  przewijać się w bok, strona nie przewija się już w poziomie (ukryte nagłówki kolumn wychodziły poza `.pg-table-wrap`),
  bieżąca zakładka przewija się do widoku, a krawędź paska z kolejnymi zakładkami wygasa (`resources/js/scroll-hints.js`).
  Kafelki pulpitu jako lista z ikoną, cały wiersz kroku konfiguracji klikalny, filtry na całą szerokość, statystyki zgód
  w dwóch kolumnach, odstęp przed wyborem ikony typu jednostki. Strona bezpieczeństwa konta ma link „Wróć do aplikacji”,
  a link powrotu do organizacji — tekst bez strzałki (jak w strefach).
- Słowniki panelu: jeden kontroler na słownik (`Http\Controllers\Panel\Dictionaries` — kraje, języki, waluty, kursy
  walut, święta, stawki VAT, jednostki miar, tłumaczenia) zamiast `Panel\DictionaryController`
  i `Panel\DictionaryActionController`; wspólne `DictionaryScreen` i `EntryDictionary`. Każda zakładka ma trasę
  `dictionaries.<zakładka>` (`DictionaryTab::routeName()`), adresy bez zmian; włączanie wpisu — trasy
  `dictionaries.<słownik>.toggle` zamiast `dictionaries.toggle`.
- `PackageText::attributes()` — nazwy pól walidacji z tłumaczeń bez powtarzania mapy w kontrolerach; wspólne opcje
  drzewa organizacji w listach wyboru (`panel/organizations/options`, wcięcie spacjami niełamiącymi) i organizacja
  nadrzędna z relacji `parent` zamiast osobnych zapytań; testy panelu z kontami z cechy `PanelAccounts`.
- Seeder stawek VAT zakłada stawki wszystkich państw UE (wcześniej tylko kraju aplikacji); kraje, które mają już
  stawki, zostają bez zmian.
- Logowanie, konto, dokumentacja (Wiki, Docs, Preview) i strona przed premierą w Material Design 3: pola logowania
  jako M3 outlined text field (`<x-polygon::sign-in.field>`), przycisk „dalej” wypełniony, karta logowania na całe okno
  na wąskim ekranie, dokumentacja z górnym paskiem, zakładkami, szufladą nawigacji (modalną poniżej 840 px, z fokusem
  i zamykaniem poza nią) i spisem treści od 1200 px. Panel akcji w strefie `polygon` jest zawsze w pełni widoczny.
- Bazowe zasady UI stref opierają się na Material Design 3, a wymagania WCAG 2.2 obowiązują w każdym trybie (docs/assety.md).

- Okno „Dostępność” strony startowej ma wyraźniejszą, pełną ikonę postaci (`famicons:accessibility`, lokalny zestaw
  `src/resources/icons/famicons.json`, licencja MIT) zamiast konturowej lucide; podziękowanie po zapisie mówi w pierwszej
  osobie („pomogą mi ustalić kolejność modułów”).
- Strona startowa na telefonie i tablecie (do 860 px) od razu pokazuje formularz zapisu, bez animacji błyskawicy
  i fiszek — jak przy ograniczonym ruchu i w trybach WCAG; zmiana szerokości okna przełącza widok bez przeładowania.
  W widoku bez animacji procent i kroki postępu od razu stoją na docelowej wartości, a podpowiedź o fiszkach znika.
- Kolejka rezerwacji nadliczbowych bloku grafiku zaczyna się po ostatnim pełnym slocie, a nie na końcu bloku: gdy
  długość bloku nie dzieli się przez długość slotu (8:00–10:00 po 25 min — sloty do 9:40), reszta czasu przypada
  pierwszej nadliczbowej (9:40), kolejne co slot (`ResourceSchedule::overflowStartsAt()`, `leftoverMinutes()`,
  `startsInLeftover()`). Bloki bez reszty — bez zmian. `BookSlot::bookOverflow(..., leftoverOnly: true)` zapisuje tylko
  to pierwsze miejsce, sprawdzane pod blokadami (docs/baza-danych.md → „Rezerwacja nadliczbowa”).
- Najkrótszy slot grafiku to 1 minuta (`ScheduleConflicts::MIN_SLOT_MINUTES`, wcześniej 5) — długość wizyty dowolna.
- Wiki, Docs i Preview (`Http\DocumentationRoutes`) są teraz publiczne (poziom `AccessTier::Public`) we wszystkich
  strefach, także z `url_key` — adres strony nie ma już segmentu hasha sesji nawet tam. Warunek wstępny dla
  statycznej publikacji dokumentacji (`simplysmart/wiki`): hash sesji w adresie zmieniał się po każdym wylogowaniu,
  więc link zapieczony raz przy eksporcie byłby nieważny dla realnej sesji. `DocumentationUrls::route()` zwraca
  zawsze adres `show`, bez rozróżnienia na strefę z `url_key`.
- Widoki dokumentacji przeniesione do `simplysmart/wiki`: `Http\Controllers\Documentation\DocumentationResponse`
  renderuje tylko górny pasek (`documentation/layout.blade.php`, zawsze żywy — CSRF wylogowania, motyw, rozmiar
  czcionki) i nowy kontrakt `Documentation\Contracts\DocumentationColumnsRenderer::render()` na całą zawartość
  `.pg-doc__columns` (spis boczny, treść, spis treści strony). Bez `simplysmart/wiki` (produkcja) domyślny
  `Documentation\StaticColumnsRenderer` czyta artefakt wyeksportowany komendą `wiki:export --format=columns`
  (`docs-static/<system>/<strefa>/<strona>.html`) — osobny plik na każdą rzeczywistą strefę z dokumentacją, bo
  adresy w spisie bocznym idą przez bieżącą strefę żądania i różnią się nawet przy identycznej treści. Brak
  artefaktu — czytelny placeholder, nie błąd 500. `Documentation\DocumentationScreen` (dane kolumn) zostaje bez
  zmian w kodzie, ale produkcja już go bezpośrednio nie woła — tylko żywy podgląd (`wiki`) i eksport.

### Fixed

- Migracja naprawcza dodaje kolumnę `source` tabeli `dictionary_syncs` środowiskom, które uruchomiły migrację ją
  tworzącą zanim ta kolumna do niej trafiła (edycja migracji po jej wdrożeniu zamiast nowej migracji) — przebieg
  synchronizacji słownika z więcej niż jednym źródłem (np. Rejestr Produktów Leczniczych) kończył się tam błędem
  SQL `Unknown column 'source'`.
- Strona bezpieczeństwa polygonu: odwołanie jednego zaufanego urządzenia wysyła jego token (dotąd id, więc kończyło
  się 404).
- Strefa bez segmentu URL (slug '') przejmuje `GET /` także wtedy, gdy projekt ma stockową trasę `/`
  w routes/web.php: `Zones\ZoneRouteRegistrar::rootRoute()` zapamiętuje trasę wejścia strefy, a `claimRoot()`
  przywraca ją po trasach aplikacji (`booted`).
- `POLYGON_TRUSTED_PROXIES=*` ufa każdemu proxy — wcześniej `*` jako element listy nie pasował do żadnego adresu.
- `FreeSlots::blocksOn()` ładuje wykonawcę bloków — przeliczenie kolejki dnia z dwoma blokami wykonawcy nie kończy się
  błędem leniwego ładowania.
- Ponowne przeliczenie kolejki tego samego dnia (`Calendar\QueueRetiming`) nie kończy się błędem bazy: wpis
  `resource_schedule_days` usunięty wcześniej (miękko — `DataModel` ma `SoftDeletes`) blokował unikalny klucz bloku
  i dnia. Wpisy dni są teraz usuwane na stałe, a wpis usunięty miękko — przywracany.
- Tytuł strony startowej nie pokazuje już chwilami „-1%” na początku napełniania błyskawicy.
- Bez JavaScriptu na wąskim ekranie błyskawica nie kurczy się do kilkudziesięciu pikseli obok fiszek — fiszki stoją
  pod nią w wierszach.
- `Permissions-Policy` każdej odpowiedzi blokowała kamerę (`camera=()`) dla każdego pochodzenia, łącznie z własnym —
  nagłówek powstał przed skanerem dokumentów i zgłaszaniem kamery stacji, więc przeglądarka potrafiła urwać podgląd
  kamery przy kolejnym żądaniu dostępu w tej samej stronie. Polityka zezwala teraz kamerze własnego pochodzenia
  (`camera=(self)`); mikrofon i lokalizacja zostają zablokowane.
- Skaner dokumentów: strona skanu ze złą albo pustą klatką kamery (np. zanim przeglądarka dostarczyła pierwszy
  prawdziwy obraz strumienia) przechodziła walidację `mimes:jpg,jpeg`, mimo że nie dawała się zdekodować jako
  obrazek — dompdf cicho wstawiał wtedy do gotowego PDF-u własny obrazek zastępczy zamiast strony, bez żadnego
  komunikatu. Nowa reguła (`Scanner\ReadablePage`, `getimagesize()`) odrzuca taką stronę przy zapisie.
- Rejestracja tras logowania strefy (`Http\SignInRoutes::register`) budowała pełne instancje kroków logowania
  (przez `SignInFlow::steps()`) tylko po to, żeby odczytać ich klucz do adresu — dla `EmailCodeStep` to eagerly
  rozwiązywało `Security\HmacKey` przy każdym boocie aplikacji, nie tylko przy obsłudze żądania. `php artisan
  config:cache` uruchamia drugi, niezależny boot aplikacji w tym samym procesie
  (`Illuminate\Foundation\Console\ConfigCacheCommand::getFreshConfiguration`); gdy w nim `POLYGON_HMAC_KEY`
  i `APP_KEY` wypadały puste, całe polecenie kończyło się błędem `RuntimeException`, zatrzymując wdrożenie przed
  `route:cache` i `view:cache`. `Contracts\SignInStep` ma teraz `routeKey()` (klucz bez instancji), a rejestracja
  tras czyta go statycznie z listy klas kroków configu strefy, bez tworzenia żadnej z nich.
- `remote.sh`: po usunięciu powyższej przyczyny drugi boot `config:cache` (opisany wyżej) nadal mógł zepsuć produkcję
  inaczej — Laravel wczytuje `.env.<APP_ENV>` zamiast `.env`, gdy taki plik istnieje i `APP_ENV` jest już znany (co
  zachodzi dopiero przy tym drugim boocie, nie przy pierwszym). Wzorzec `.env.production` zostaje na serwerze
  celowo z pustym `APP_KEY` (żeby nie unieważnić sesji), więc ten drugi boot czytał wzorzec zamiast scalonego
  `.env` i kasował prawdziwy klucz w pamięci procesu — `config:cache` zapisywał tak uszkodzoną konfigurację
  do cache'u, więc każde kolejne żądanie kończyło się `MissingAppKeyException`, aż do `config:clear`. `remote.sh`
  dopisuje teraz do wzorca ten sam klucz co do scalonego `.env`, żeby oba pliki były spójne.

### Added

- `vendor/bin/package-check [<projekt>]`: bramki paczek projektu, każda paczka osobno — jej `composer check` i jej testy
  integracyjne. Z projektem tylko paczka `simplysmart/<projekt>` i paczki, z których korzysta (w kolejności zależności),
  więc wdrożenie jednej paczki nie uruchamia testów innej; bez projektu — wszystkie paczki (docs/deploy.md → „Bramki
  paczek w projekcie”).

### Security

- Każda odpowiedź aplikacji ma nagłówki bezpieczeństwa: strony tylko w ramkach tej samej witryny (`X-Frame-Options`,
  CSP `frame-ancestors` — ochrona ekranów PIN-u przed clickjackingiem), `nosniff`, `Referrer-Policy: same-origin`,
  `Permissions-Policy`, a po HTTPS poza środowiskiem `local` — HSTS.
- Równoległe żądania nie zgadują już PIN-u ponad limit prób: sprawdzenie idzie w transakcji na zablokowanym wierszu
  konta (licznik ze stanu bazy, nie z kopii wczytanej w żądaniu), a limity logowania liczą próbę przed porównaniem
  z limitem. Maile o odrzuconym PIN-ie i blokadzie wychodzą po zatwierdzeniu transakcji.

### Removed

- Tokeny motywu Polygon `--pg-*` (`--pg-bg`, `--pg-surface`, `--pg-accent` itd.) i warianty `.pg-button--secondary`,
  `.pg-button--soft`, klasy `.pg-input`, `.pg-field*` — zastępują je tokeny `--md-sys-*` i komponenty M3
  (`.pg-button--outlined`, `.pg-button--tonal`, `.pg-text-field*`).
- `Http\Controllers\Documentation\DocumentationEntryController`, `Http\DocumentationRoutes::registerEntries()`
  i `entryName()` — martwe po publicznym dostępie do dokumentacji (wejście bez hasha sesji nie jest już potrzebne,
  bo trasa `show` sama nigdy nie ma hasha).

### Fixed

- Testy integracyjne (19 plików w `tests/Integration/{Panel,Icd,MedicinalProducts,Zones,Whistleblowing,
  Install,Permissions}` oraz `Tests\Support\ZonePackageTestCase::signInFresh()`, dziedziczona przez testy paczek
  strefy) nie zakładały organizacji hero przed `polygon:install` — niewidoczne w pojedynczej paczce, ale
  `Install\ThemeInstaller` zaczyna jej wymagać, gdy którykolwiek scalony plik instalacji niesie sekcję `"theme"`
  (tylko `simplo`), czyli dopiero w projekcie z kilkoma paczkami stref naraz. Każde takie wywołanie poprzedzone
  teraz `$this->seed(HeroOrganizationSeeder::class)` (albo `OrganizationsSeeder::class`, zgodnie z konwencją
  pliku), poza dwoma testami celowo sprawdzającymi brak hero org.

## [0.15.0] - 2026-11-29

### Changed

- Przycisk drugorzędny (`.pg-button--secondary`) ma szare tło (`--pg-sunken`) zamiast białego, a po najechaniu ciemnieje o odcień; tak samo we wszystkich trybach kolorów.
- **BREAKING** Kod do zmiany PIN-u (`account.pin.code`) jest wysyłany dopiero po poprawnym obecnym PIN-ie (pole `current_pin`, błędy liczone do blokady); żądanie JSON dostaje odpowiedź JSON. Odrzucona zmiana PIN-u wraca do swojej sekcji bez zapisywania wpisanych PIN-ów i kodu w sesji. Zamiast `SecurityController::redirectTo()` — `Http\SecurityPage`.
- **BREAKING** Paczka w układzie Laravela w `src/` (docs/strefy.md → „Układ paczki”): klasy w `src/app/`, a `config/`, `database/`, `lang/`, `public/` i `resources/` (z `resources/brand/` zamiast `src/Brand/`) w `src/`; w katalogu głównym zostają pliki deweloperskie, `bin/`, `docs/` i `tests/`. Nowe nazwy klas: `Providers\PolygonServiceProvider`, `Console\Commands\*` (wszystkie komendy, m.in. `Console\Commands\CreateZoneAccountCommand` dla stref), `Support\PolygonConfig`. Plik instalacji: `src/database/install/polygon.json`, wzór konfiguracji wdrożenia: `src/resources/deploy/deploy-vendor.env.example`.
- Leniwe ładowanie relacji Eloquent jest zablokowane poza produkcją (`Model::preventLazyLoading()`): w testach przerywa żądanie wyjątkiem, na pozostałych środowiskach (lokalnie, przed-produkcja) trafia do logu jako ostrzeżenie — paczki ładują relacje z góry (`with()` / `load()`).
- Orkiestrator assetów (`bin/assets.mjs`) uwzględnia `root` z `vite.config.js` paczki: wejścia i klucze manifestu liczą się od niego, a build trafia do `<root>/public/build/`; paczki bez `root` budują się jak dotąd.
- Orkiestrator assetów rozumie `tailwind: true` w `vite.config.js` paczki: dokłada plugin `@tailwindcss/vite` z `node_modules` projektu (jak samo Vite), dla paczek chcących mieć niezależny od swojego zwykłego SCSS temat Tailwind na wybrane wejścia (docs/assety.md → „Tailwind w paczce”).
- Nowa kolorystyka motywu Polygon we wszystkich trybach: ciepłe neutralne tła, turkusowy akcent, kolory stanów dobrane do
  nich; nowe tokeny `--pg-bar` (górny pasek), `--pg-title` (nagłówki), `--pg-info` / `--pg-info-bg` (informacja, odznaka
  `info` i alert NOTE zamiast koloru akcentu) i `--pg-focus` (obrys fokusu).
- Preview to jeden motyw Polygon: podstawy, komponenty, cały motyw i na końcu zasady globalne, które dziedziczą strony
  powyżej. „Kolory” zbierają warstwy, role i wartości tokenów, tryby i kontrast; rozmiar tekstu jest w „Typografii”.

### Added

- Strefa `polygon` ma własne ekrany logowania i konta w motywie Polygon (`polygon::auth.*`, `polygon::account.*`) i
  własne maile (`polygon::mail`); po zalogowaniu otwiera się Docs (`Documentation\DocumentationZoneHome`), a nagłówek
  dokumentacji ma link do bezpieczeństwa konta i wylogowanie. Wiki, Docs i Preview są więc dostępne także pod
  `/polygon/…` (po zalogowaniu).
- Publiczna strona startowa Polygon przed premierą pod `/polygon` (`polygon.home`) z formularzem zapisu
  (`polygon.prelaunch.sign-up`, limit 5 na minutę): adres i zaznaczone aplikacje trafiają mailem
  (`Mail\PrelaunchSignUpMail`) na skrzynkę z `POLYGON_PRELAUNCH_NOTIFY_EMAIL` (domyślnie `support@simplysmart.pl`).
- Ustawienia cookies na stronie startowej: pasek zgody ma przycisk „Ustawienia”, a okno „Ustawienia cookies” pozwala
  włączyć osobno kategorie analityczne i marketingowe (`Consent\ConsentCategory`; niezbędne zawsze włączone); otwiera je
  też przycisk w stopce każdej strony. Wybór trafia do ciasteczka `polygon_consent` (`Consent\ConsentCookie`, 180 dni,
  zmiana wersji pyta ponownie), do Google Consent Mode v2 (`dataLayer`) i jako zdarzenie `polygon:consent`
  (`resources/js/cookie-consent.js`). Okno odsyła do instrukcji zarządzania cookies w ustawieniach przeglądarki.
- Polityka prywatności (`/polygon/polityka-prywatnosci`, `polygon.privacy`) i polityka cookies (`/polygon/polityka-cookies`,
  `polygon.cookies`) strony startowej, linkowane ze stopki, paska zgody i formularza zapisu (`Prelaunch\LegalDocument`).
  Polityka cookies wylicza kategorie zgód, ciasteczka polygonu (`Consent\KnownCookie`) i instrukcje przeglądarek
  (`Consent\BrowserCookieHelp`). Administrator danych z `POLYGON_PRELAUNCH_CONTROLLER` (domyślnie `Marcin Ulężałka`) i
  `POLYGON_PRELAUNCH_PRIVACY_EMAIL` (domyślnie `support@simplysmart.pl`).
- Przełącznik trybu kolorów auto / jasny / ciemny w nagłówku strony startowej i stron polityk
  (`resources/js/theme-toggle.js`): trzy przyciski w kontenerze z przesuwanym wskaźnikiem, obsługa strzałkami jak grupa
  radiowa; wybór trafia do ciasteczka `polygon_theme` wspólnego ze strefami, a „auto” idzie za ustawieniem systemu.
- Okno „Dostępność” obok przełącznika trybów na stronie startowej i stronach polityk
  (`resources/js/accessibility-menu.js`): przycisk z symbolem dostępności rozwija kartę w wyglądzie formularza zapisu
  (szary nagłówek i stopka z „Przywróć domyślne” / „Gotowe”, jasna treść) z rozmiarem tekstu A / AA / AAA (ciasteczko `polygon_font_size`) i kontrastem
  standardowym / WCAG / WCAG duży kontrast (motywy `wcag` i `wcag-contrast`, ciasteczko `polygon_theme`; „auto” przy
  `prefers-contrast: more` daje duży kontrast). Zmiany działają od razu, okno obsługuje klawiaturę (strzałki, Escape).
- Strona startowa i strony polityk w trybach WCAG 2.2: w trybach WCAG (i przy `prefers-reduced-motion`) nic nie rusza
  się samo — zamiast animacji błyskawicy od razu formularz zapisu, bez odliczania (2.2.2); zmiana trybu zatrzymuje albo
  wznawia animację bez przeładowania. Każdy element ma widoczny fokus w kolorze `--pg-focus` (2.4.7), pasek zgody nie
  zasłania elementu z fokusem (2.4.11), a wskaźnik przełącznika ma obramowanie w kontraście kontrolek (1.4.11).
- Dane do faktury kontrahenta osobno od danych firmy: kolumny `billing_*` w `contractors` (pełna nazwa nabywcy, NIP,
  adres, kraj, osoba kontaktowa i e-mail do wysyłki faktur — migracja `add_billing_columns_to_contractors`), zapis
  `Contractors\SaveBillingData` (`BillingData`; NIP sprawdzany, ale nie unikalny) i `Contractor::hasBillingData()`.
- `Queries\Contractors\ContractorSearch::in()` przyjmuje opcjonalne domknięcie `$order` z własną kolejnością wyniku
  zamiast nazwy (np. sortowanie listy po kolumnach w paczce strefy).

- Po wygaśnięciu sesji konto wraca do kontekstu (organizacja i rola) ostatnio wybranego w przełączniku, a po wylogowaniu
  zaczyna od domyślnego (`Organizations\LastContext`, `json_default_settings.last_context`).
- Modele danych i konta mają `jsonAttribute()` i `putJsonAttributes()` — odczyt i zapis kluczy `json_attributes` bez zmiany
  pozostałych; `Identifiers\Pesel::birthDateFrom()` daje datę urodzenia z pierwszych cyfr numeru także przy błędnej reszcie.
- Logotyp „Polygon” z błyskawicą w `src/resources/brand/logo/` (`polygon.svg` w kolorze tekstu oraz wersje na jasne i ciemne tło).
- Layout obszaru logowania w motywie Polygon (`polygon::layouts.sign-in`, docs/strefy.md → „Layout logowania”): tło gradientowe, hasło,
  karta na środku okna, `<x-polygon::sign-in>` z `.hero`, `.field` i `.submit`, przycisk `.pg-button--soft`, nowe tokeny `--pg-backdrop`,
  `--pg-on-backdrop`, `--pg-on-backdrop-fade`, `--pg-glass` i `--pg-glass-border`; podgląd w Preview.
- Nawigacja z samych ikon w motywie Polygon: `<x-polygon::sidebar-nav-icon>` z `.group` i `.item`, domyślnie w połowie wysokości
  ekranu (`:centered="false"` — w układzie strony), `action-slide` — zaznaczenie przesuwa się do klikniętej ikony (`initSidebarNavIcon()`), nowe tokeny `--pg-ring` (pierścień kafelka ikony) i `--pg-border-fade`, podgląd w Preview („Nawigacja z ikon”).
- Avatar użytkownika `<x-polygon::avatar>` (zdjęcie albo inicjały, rozmiary `size-{wartość}`) o kształcie kafelka ikony nawigacji, z ramką grubości pierścienia ikony
  w kolorze użytkownika (krycie — nowy token `--pg-ring-opacity`), i pozycja użytkownika w nawigacji z ikon
  `<x-polygon::sidebar-nav-user>`; `.item` ma slot `tile` na własny kafelek.
- Definiowanie PIN-u po zalogowaniu: strefa z `PinStep` bez `PinSetupStep` w `auth.steps` wpuszcza konto bez PIN-u samym kodem wyłącznie na stronę ustawienia PIN-u (`Auth\MissingPin`, `Auth\DefinePin`, `account.pin.define`; docs/strefy.md). Zaufane urządzenie nie zwalnia konta bez PIN-u z kodu z e-maila.
- Klawiatura numeryczna PIN-u jako komponent bazowy: `<x-polygon::pinpad>`, układ `Pinpad\PinpadAssets`, zachowanie `initPinpad()` (docs/strefy.md → „Klawiatura numeryczna PIN-u”, podgląd w Preview).
- Własne strony sekcji bezpieczeństwa strefy (`zone.auth.security_pages`: `pin`, `recovery`, `devices`; docs/strefy.md): wracają na nie akcje sekcji, dawne adresy i link z maila o nowym urządzeniu (`Http\SecurityPage`), więc strefa nie powtarza kontrolerów konta.
- Motyw Polygon (docs/assety.md → „Motyw Polygon”): tokeny `--pg-*` w czterech trybach i komponenty `.pg-*` (przyciski, karty,
  pola, odznaki, tabele, kolory toastów, dzwonka i panelu akcji) jako opcjonalne wejścia `Theme\ThemeAssets::ENTRIES`, z podglądem
  w Preview i testem kontrastu trybów WCAG.
- Wiki, Docs i Preview — trzy systemy dokumentacji w konwencji docs Laravela i układzie trzech kolumn (spis bazowy, treść,
  spis treści strony; docs/dokumentacja.md): Wiki (`wiki/`, biznesowa), Docs (`docs/`, techniczna) i Preview (`preview/`,
  design system z żywymi przykładami), po zalogowaniu w każdej strefie z ekranami (`Http\DocumentationRoutes`). Paczki
  dopisują swoje katalogi przez `Documentation\DocumentationSources`, a adresy stron daje `Documentation\DocumentationUrls`.
  Strony Wiki i część Preview to szkice. Nowa jawna zależność `league/commonmark`.
- Rezerwacja od ręki w kalendarzu (`Calendar\BookSlot::bookInstant()`): na podaną godzinę, długość i zasób, bez
  sprawdzania siatki slotów grafiku — np. wykonawca zapisujący pacjenta, który jest u niego teraz. Rezerwację odróżnia
  `ResourceBooking::INSTANT` (`isInstant()`); zajmuje swój czas jak zwykła rezerwacja, więc pokrywane sloty nie są wolne.
- `Enums\MailEncryption` — szyfrowanie skrzynki pocztowej (SSL/TLS, pusta wartość — bez szyfrowania) z etykietami,
  opcjami listy wyboru i schematem transportu SMTP (`smtpScheme()`, dotąd warunek powtarzany w każdym mailerze).
- `putDefaultSettings()` na modelach ze standardowymi kolumnami — jedyne miejsce zapisu kluczy pierwszego poziomu
  `json_default_settings` (wartość null usuwa klucz, reszta ustawień zostaje); korzystają z niego położenie panelu
  akcji i domyślna organizacja konta, a strefy — dla własnych ustawień konta.
- `Auth\Devices\TrustedDevicesOverview` (zaufane urządzenia konta i urządzenie bieżącej przeglądarki do widoku)
  i `Auth\PinFormSettings` (długości do formularzy PIN-u) — wspólne dla strony bezpieczeństwa i ekranów stref.
- Rozmiar czcionki interfejsu jako preferencja wspólna dla stref (`Enums\FontSize`, `View\FontSizePreference`,
  ciasteczko `polygon_font_size`), na wzór trybu kolorystycznego (docs/assety.md → „Rozmiar czcionki”).
- Pełne zestawy ikon Iconify (`heroicons`, `tabler`, `lucide`, `system-uicons`) serwowane lokalnie, bez zapytań do API
  Iconify (`Icons\LocalIconSets`, `IconCatalog::exists()`/`svg()`/`localSets()`/`localIconsBaseUrl()`, docs/ikony.md →
  „Pełne zestawy lokalne”) — dane z npm `@iconify-json/*`, pliki statyczne `src/public/icons/<prefix>.json` serwowane
  jak każdy plik `src/public/` (`php artisan polygon:assets`, bez PHP w czasie żądania). `POLYGON_ICON_SETS` domyślnie
  dokłada `heroicons` i `system-uicons` do listy dozwolonych zestawów.
- Pływający panel akcji (docs/strefy.md → „Pływający panel akcji”): położenie wybierane per konto (`Enums\FloatingPanelPosition` — 8 miejsc, domyślnie prawy dolny róg; `FloatingPanel\FloatingPanelPreference`, trasa `account.floating-panel`), układ `resources/scss/floating-panel.scss` (`FloatingPanel\FloatingPanelAssets`) i zachowanie `resources/js/floating-panel.js` (`initFloatingPanel()`); toasty stoją przy panelu (`initNotifications()` z opcją `toasts`, domyślnie `[data-pg-toasts]`) i chowają się pod panel w stronę krawędzi (kierunek animacji ze zmiennych `--pg-toast-in-*` / `--pg-toast-out-*`). Znaczniki, kolory i treść panelu daje strefa.
- Dziennik zdarzeń konta (docs/baza-danych.md → „Dziennik zdarzeń konta”, `Queries\EventLog\AccountEventLog`): jeden dla wszystkich stref i paczek, z kanałem zdarzenia (`Enums\EventChannel`: historia, powiadomienie, bezpieczeństwo, API) — zmiany z wszystkich tabel historii po aktorze, powiadomienia z komunikatów statusu (middleware strefy), zdarzenia logowania i konta (listener `Auth\Events`); paczka dokłada źródła przez `Contracts\EventLogSource` i tag `AccountEventLog::SOURCES_TAG`. Uruchom `php artisan migrate` (tabela techniczna `account_events` i indeks aktora `<tabela>_history_actor_index` w każdej tabeli historii; `History::create()` dodaje go nowym tabelom).
- Kontekst roli strefy (`role_contexts: true`, docs/strefy.md → „Kontekst roli”): kontekst konta to para organizacja + jedna rola — konto z kilkoma rolami w organizacji pracuje w jednej naraz (uprawnienia tylko z niej, `Permissions\ActiveRole`), przełącza się między parami bez ponownego logowania (pole `role` w `account.organization.switch`), a domyślny kontekst po zalogowaniu zapisuje się z rolą (`json_default_settings.role`). Nowe: `CurrentOrganization::role()` i `offers()`, `OrganizationContext::$role` i `label()`, `OrganizationRoles::ranked()` (role od najważniejszej — kolejność kontekstów) i `broadest()`.
- Testy logiki zależnej od Laravela w paczce: `tests/Integration/<Obszar>` z fixture'ami w `tests/Fixtures` (strefy testowe, odpowiedzi Fakturowni, kalendarz), uruchamiane z projektu zestawem `Packages`; `composer test` paczki obejmuje testy bez frameworka.
- `Listing\SortableColumn` i trait `Listing\SortsByColumn`: sortowanie listy po kolumnie jako enum (`kolumna` / `-kolumna` w parametrze `sort`, kolumny, kierunek, przełączenie nagłówka) oraz wspólne teksty dymka `polygon::forms.sort_asc` / `sort_desc`.
- `LocalFormatter::compare()` i helper `local_compare()`: porównanie tekstów w kolejności alfabetu języka (Ł po L, Ż po Z w pl) do sortowania nazw; `Queries\Organizations\OrganizationUnits::root()` — organizacja główna drzewa (najwyższy przodek poza hero), używana przez konta fakturowania.
- `Http\RequestInput` (tekst wymagany `required()` i opcjonalny `text()`, dzień z `?date=`, data z pola formularza z komunikatem `polygon::forms.date_invalid`), `Localization\DateFormat` (daty lokalne DD-MM-RRRR i ISO, reguła walidacji pola daty `INPUT_RULE`) i `Localization\PhonePrefixes` (numery kierunkowe pól telefonu ze słownika krajów, usługa `scoped`) — wspólne dla stref.
- `Validation\FieldRejected` renderuje się jak błąd walidacji (formularz wraca z błędem pod polem, JSON — 422) i nie jest logowany, więc kontrolery nie przechwytują odrzuceń tylko po to, żeby je przepakować.
- `Calendar\FreeSlots::between()`: wolne terminy wykonawcy w okresie — grafiki, rezerwacje, dni wolne, grafiki blokujące i najmy wczytane raz na cały okres, siatka w pamięci; `on()` i `days()` z niej korzystają, więc szukanie wolnych dni nie pyta bazy o każdy dzień.
- `Queries\Leases\ResourceLeases::bookingCountsFor()`: wizyty wielu najmów po stanie jednym zapytaniem (lista najmów bez zapytania na każdy najem); `bookingCounts()` z niego korzysta.
- `Http\FileResponse::inline()` / `attachment()`: plik z pamięci jako odpowiedź z nagłówkiem `Content-Disposition` według RFC 6266 (nazwa UTF-8 i zastępcza ASCII, bez znaków sterujących, ukośników i cudzysłowów), `no-store` i `nosniff`.
- Adres strony bezpieczeństwa konta (`account/security`, `Http\AccountRoutes`) jest teraz `auth.security_path` strefy (`Auth\ZoneAuthSettings`, domyślnie `security` — bez zmian dla stref bez nadpisania): strefa przechodząca na nowy widok tej strony zwalnia nim dotychczasowy adres pod nową treść we własnych trasach (np. `security-1`), bez wpływu na pozostałe strefy. Nazwa trasy (`AccountRoutes::SECURITY`) zostaje ta sama niezależnie od adresu.

### Fixed

- Po ponownym zalogowaniu (np. po wygaśnięciu sesji w roli innej niż domyślna) strona zapamiętana przed logowaniem, do której
  konto nie ma uprawnień w bieżącym kontekście, jest pomijana i otwiera się strona startowa konta — zamiast 403.
- Toast z paskiem odliczania zamyka się, gdy pasek dojdzie do końca — także po najechaniu, które wstrzymuje pasek, zamiast samego zegara.
- Migracja `2026_11_19_000000_create_account_events_table` i kanał `history` dziennika zdarzeń konta
  (`EventLog\Sources\HistoryEvents`) biorą tylko tabele `*_history` bieżącej bazy połączenia. Dotąd na MySQL widziały
  też tabele innych baz tego samego użytkownika, więc migracja przerywała się na serwerze z kilkoma projektami („Table
  '<baza>.<tabela>_history' doesn't exist”), zostawiając `account_events` bez wpisu w `migrations`, a dziennik
  odpytywał obce tabele.
- Komunikaty walidacji logowania i zmiany PIN-u po polsku z czytelną nazwą pola („Pole PIN…”, „potwierdzenie PIN-u”,
  „kod”) zamiast technicznej (`current pin`); plakietka bieżącego urządzenia na liście zaufanych urządzeń wielką literą.

- Toast powiadomień zamyka się zawsze — także bez arkusza mechanizmu albo z wyłączoną animacją (dotąd czekał na
  koniec animacji wyjścia, która wtedy nie przychodziła) — a po zjechaniu z niego myszą znów chowa się sam.
- Wyszukiwanie kontrahentów po nazwie traktuje `%` i `_` we frazie jak zwykłe znaki (`Database\LikePattern`), a nie jak symbole wieloznaczne.

## [0.14.0] - 2026-11-15

### Added

- Wspólna baza odmów zapisu z polem formularza `Validation\FieldRejected` (`$field`, `toValidationException()` — błąd walidacji przy tym polu): dziedziczą po niej `Contractors\ContractorRejected` i `Invoicing\InvoicingRejected`, a paczki stref mogą oprzeć na niej własne odmowy i zamieniać je na błąd formularza jednym wywołaniem.
- Domyślny hash sesji w adresie stref z logowaniem (`polygon.zones.url_key`, `ZONE_URL_KEY`, domyślnie `false`) — strefa bez własnego `url_key` dziedziczy go teraz zamiast sztywnego `false` (`Zones\ZoneDefinitionFactory`), tak jak dotychczasowy `polygon.zones.session_lifetime`; strefa nadpisuje go jawną wartością bool w swoim configu.
- Powiadomienia strefy jako toast w dolnym prawym rogu i dzwonek z historią w pasku nawigacji (`Notifications\NotificationKind`, `Notification`, `FlashNotifications` — komunikat statusu po akcji i błędy walidacji jako jedna lista, zamiast pasków nad treścią ekranu): układ, animacje i zachowanie (`resources/js/notifications.js`, `resources/scss/notifications.scss`, `Notifications\NotificationAssets`) budowane własnym Vite paczki i rejestrowane w `Assets\PackageAssets` pod nazwą `polygon` — strefa dostaje je wejściem `@packageAssets('polygon', NotificationAssets::ENTRIES)` i importuje `initNotifications()` we własnym wejściu JS, podając tylko ikony i nazwę strefy (osobna historia w `localStorage` na strefę).

## [0.13.0] - 2026-11-12

### Added

- Kontrahent tylko lokalny (`Contractor::isInvoicingLocalOnly()`, `markInvoicingLocalOnly()` — `json_attributes.invoicing.local_only`): synchronizacja z Fakturownią go nie wysyła (np. pracodawcy z importu historii bez klienta w Fakturowni); wystawienie faktury takiemu kontrahentowi nadal zakłada klienta.
- Skrypt crona projektu `vendor/bin/polygon-cron` (`docs/deploy.md`, „Cron”): jeden wpis crona co minutę uruchamia równolegle harmonogram (`schedule:run`) i worker kolejki (tylko gdy kolejka nie jest `sync`, jeden naraz przez `flock`), błędy zapisuje w `storage/logs/cron.log`; `--dry-run` pokazuje polecenia. Kolejne zadania serwera dopisuje się w skrypcie.
- Faktury i integracja z Fakturownią (`docs/baza-danych.md` §21): tabele `invoicing_accounts` (konto organizacji głównej, szyfrowany token API), `invoicing_contractor_links`, `invoices` i `invoice_items`; klient API Fakturowni z ponawianiem odczytów i tokenem usuwanym z komunikatów błędów; dwukierunkowa synchronizacja kontrahentów z klientami (dopasowanie po NIP-ie, wygrywa nowsza zmiana, bez pętli zwrotnej) — po zapisie kontrahenta z kolejki i ręcznie (`polygon:invoicing:contractors-sync`); wystawienie faktury z migawką stron i kwotami VAT liczonymi dziesiętnie, wysyłka z kolejki bez duplikatów po ponowieniu (`oid`), PDF przez serwer, ponowienie (`polygon:invoicing:invoices-send`). Wymaga migracji, workera kolejki i harmonogramu.
- Pobieranie faktur VAT i pro form z Fakturowni do kart kontrahentów (`Invoicing\ImportInvoices`, `docs/baza-danych.md` §21): od 1 stycznia poprzedniego roku, potem tylko zmienione; pozycje i stawki (`zw`, `np`, procent), stan w Fakturowni (np. opłacona) i data zapłaty, także dla faktur wystawionych w aplikacji (rozpoznanych po `oid`, bez duplikatów); nabywca spoza kartoteki zakładany jako kontrahent; pobrane faktury tylko do odczytu. Synchronizacja w dwóch trybach (`Invoicing\SyncInvoicing` — kontrahenci, faktury, wysyłka kolejki, raport w koncie): automatycznie raz na dobę (`polygon:invoicing:sync`, godzina `INVOICING_SYNC_AT`, domyślnie 02:30, przełącznik `auto_sync` konta) i na żądanie (`Jobs\SyncInvoicingJob`); zastępuje cogodzinną synchronizację kontrahentów. Wymaga migracji i crona `schedule:run`.
- `<strefa>:account:create` zakłada konto od razu w organizacjach z rolami w każdej z nich: `--organization=<klucz>=<rola>,<rola>` (powtarzalna, klucz organizacji z pliku instalacji) i `--default-organization=<klucz>` (bez niej — jedyna podana organizacja jest domyślnym kontekstem po zalogowaniu); konto, członkostwa i role w jednej transakcji — nieznany klucz albo rola nie zostawia konta.
- Ikony Iconify (`docs/ikony.md`): nazwa `zestaw:ikona` i znacznik web componentu `iconify-icon` (`Icons\IconifyIcon`), lokalne kolekcje Iconify JSON składane w SVG na serwerze dla PDF (`Icons\IconifyCollection`), dozwolone zestawy (`polygon.icons.sets`, `POLYGON_ICON_SETS`, domyślnie lucide, fluent, tabler, healthicons) i sprawdzanie ikony w API Iconify z cache (`Icons\IconCatalog`, `POLYGON_ICONIFY_API`), reguła `Rules\IconName` (teksty `icons.*`), komendy deweloperskie `polygon:icons:subset` (wycinek zestawu do lokalnego JSON) i `polygon:icons:png` (ikona do e-maila jako PNG przez rsvg-convert albo inkscape). `Organization::icon()` przyjmuje też dowolną nazwę `zestaw:ikona`.
- Orkiestrator assetów: JS paczki może importować pakiety npm projektu (gołe importy rozwiązywane od katalogu projektu).
- Komenda `php artisan polygon:calendar:overflow-repair` (`Calendar\OverflowQueueRepair`): jednorazowo po wdrożeniu nadaje kolejne godziny rezerwacjom nadliczbowym od dziś zapisanym jeszcze na samym końcu bloku; rezerwacji już w kolejce nie rusza, uruchomiona ponownie niczego nie zmienia.
- `composer check` w paczce: lint, PHPStan i testy w jednym przebiegu; projekt uruchamia go przy `composer deploy` (`check:packages`). Przed commitem wystarczą testy obejmujące zmianę (`docs/deploy.md`).
- Reset PIN-u przez właściciela konta (`Auth\ResetOwnPin`, trasa `<strefa>.account.pin.reset`): po obecnym PIN-ie (liczonym do blokady, wspólny limit ze zmianą PIN-u) PIN zostaje usunięty, wszystkie sesje i zaufane urządzenia unieważnione (`AccessRevocationReason::PinResetByOwner`), a konto wylogowane z komunikatem i potwierdzeniem e-mailem (`Mail\PinResetMail`, szablon strefy `pin-reset`, teksty `emails.pin_reset.*`); nowy PIN ustawia przy następnym logowaniu kodem. Teksty opisu procesu `account.pin_reset_*`.
- Domyślna organizacja konta po zalogowaniu: zapisana per osoba w `json_default_settings.organization` konta strefy (`Organizations\DefaultOrganization`). Osoba ustawia ją sama (trasa `<strefa>.account.organization.default`, `OrganizationContext::$default` dla przełącznika) albo plik instalacji (`accounts[].defaults.organization`, tylko gdy konto nie ma jeszcze własnego wyboru). Organizacja, która przestała być kontekstem konta, jest pomijana — wtedy jak dotąd najstarsze członkostwo.

### Changed

- Rezerwacja nadliczbowa (`BookSlot::bookOverflow()`) ma własną godzinę zapisaną w bazie: pierwsze wolne miejsce co `slot_minutes` od końca bloku (`FreeSlots::nextOverflow()`, `ResourceSchedule::nextOverflowAt()`; miejsce odwołanej wraca do kolejki), na jeden slot, zamiast zerowej długości na końcu bloku. Z blokiem wiąże ją `json_attributes.overflow_after` (`ResourceBooking::OVERFLOW_AFTER`, `ResourceSchedule::holds()`); slotów dalej nie zajmuje. `FreeSlots::roomTakenAfter()` sprawdza gabinet w slocie kolejnej rezerwacji nadliczbowej.
- Wolne terminy dnia dzisiejszego (`Calendar\FreeSlots`): cały grafik dnia, także sloty, których godzina już minęła — nie znikają w trakcie dnia i można na nie zapisać (`BookSlot::book()`); zapis nadliczbowy (`bookOverflow()`) dziś także po końcu bloku. Terminów nie ma tylko w dniach wcześniejszych niż dziś.

### Fixed

- Grafiku z przyszłymi rezerwacjami nadliczbowymi nie można już usunąć (`SaveSchedule::delete()`) — wcześniej nie były liczone, bo stały na samym końcu bloku.
- Strefa czasowa aplikacji z `APP_TIMEZONE` (`Localization\ApplicationTimezone`, `PolygonConfig::TIMEZONE`): stockowy `config/app.php` Laravela ma na sztywno UTC, więc `now()` i `today()` liczyły czas UTC, a godziny grafików są lokalne. Pusta albo nieznana wartość zostawia strefę frameworka. Znaczniki czasu zapisane wcześniej w UTC (`created_at` itp.) są teraz czytane w strefie aplikacji.

## [0.12.0] - 2026-11-10

### Added

- Przyjmujący bloku grafiku i rezerwacji: `ResourceSchedule::performerAccount()` / `performerName()` i `ResourceBooking::performerAccount()` / `performerName()` (wspólna logika w `Calendar\Performer`) — konto strefy wykonawcy albo null i jego nazwa do wyświetlenia albo pusty tekst, bez sprawdzania typu relacji polimorficznej `performer` w kodzie stref; korzystają z nich `Calendar\FreeSlots` i `Leases\Wallboard`.
- Data zawarcia umowy najmu: kolumna `resource_leases.signed_on` (`ResourceLease::SIGNED_ON`, migracja z synchronizacją triggerów historii, `LeaseInput::$signedOn`, pole `signed` umowy w plikach instalacji) — tylko informacja o podpisaniu; okres i cykl tygodni okien liczą się nadal od `valid_from` (rozpoczęcie cyklu).
- Rezerwacja nadliczbowa w kalendarzu (`Calendar\BookSlot::bookOverflow()`, `FreeSlots::scheduleEndingAt()`): ponad wolne sloty, na końcu bloku grafiku, o zerowej długości (nie zajmuje slotów), oznaczona `json_attributes.overflow` (`ResourceBooking::OVERFLOW`, `isOverflow()`); czy wykonawca przyjmuje nadliczbowo, decyduje paczka strefy. `FreeSlots::roomTakenAfter()` sprawdza dostępność zasobu przez slot po końcu bloku (`Calendar\RoomTaken`, `Enums\RoomTakenBy`: inny grafik, najem na wyłączność innej jednostki, rezerwacja innego wykonawcy).
- Stan rezerwacji „wykonana” (`BookingStatus::Completed`): zajmuje termin, osiągalny z zapisanej i potwierdzonej, końcowy (`Calendar\BookingStatusChange`).
- Czas potwierdzenia rezerwacji: kolumna `resource_bookings.confirmed_at` (`ResourceBooking::CONFIRMED_AT`, migracja z synchronizacją triggerów historii), ustawiana przez `Calendar\BookingStatusChange` przy potwierdzeniu obok `confirmed_by`.
- Polecenie po wdrożeniu w konfiguracji projektu: `DEPLOY_RELOAD` (serwer) i `PREPRODUCTION_RELOAD` (przed-produkcja), np. przeładowanie PHP-FPM, żeby opcache nie serwował starego kodu i starego cache tras (`docs/deploy.md`, „Cache i opcache”).
- Assety paczek budowane Vite (`docs/assety.md`): orkiestrator `bin/assets.mjs {build|dev}` (skrypty `npm run build`/`dev` projektu) buduje każdą paczkę z `vite.config.js` do jej `public/build/` Vite i preprocesorami z projektu; `Assets\PackageAssets` (rejestr paczek, dyrektywa `@packageAssets`), `php artisan polygon:assets` (symlink albo `--copy` do `public/vendor/<paczka>`), krok `polygon:assets` w deployu.
- Tryby kolorystyczne `Enums\ColorTheme` (automatyczny, jasny, ciemny, WCAG, WCAG duży kontrast) i `View\ColorThemePreference` (ciasteczko `polygon_theme` bez szyfrowania) dla `data-theme` na `<html>`.
- Strona startowa konta po zalogowaniu (klucz `home` configu strefy, `Contracts\ZoneHome`): strefa wybiera trasę dla konta (np. pulpit roli) w zespole spatie bieżącej organizacji; bez niej, bez wyboru albo gdy trasy nie ma — jak dotąd `<strefa>.dashboard`.

### Changed

- `Zones\ZonePermission::middleware()` przyjmuje kilka uprawnień — trasa otwiera się przy dowolnym z nich (`zone.permission:a,b`).
- Deploy (`remote.sh`) czyści cache konfiguracji, tras, widoków i zdarzeń zaraz po instalacji paczek (wcześniej dopiero na końcu), a na końcu restartuje workery kolejki (`queue:restart`).
- Hash sesji w adresie (`url_key` strefy) stoi teraz po slugu strefy: `/<slug>/<hash>/…` zamiast `/<hash>/<slug>/…` — wszystkie adresy strefy zaczynają się od jej sluga.

### Fixed

- Strona startowa konta (`home` strefy, np. pulpit roli) zamiast ogólnego pulpitu: dla zalogowanego na trasie tylko dla gości (`ZoneRedirects::userRedirect()`), na wejściu do strefy (nowe `ZoneRedirects::entry()`) i po zalogowaniu, gdy zamierzoną stroną był ogólny pulpit (`ZoneRedirects::isDashboard()` w `CompleteSignIn`).
- Hash sesji w adresie (`url_key`): po ponownym zalogowaniu zamierzona strona zapamiętana z hashem poprzedniej sesji (po wylogowaniu albo wygaśnięciu sesji) dawała 404 — teraz dostaje hash nowej sesji (`Zones\ZoneUrlKey::rewrite()` w `Auth\SignIn\CompleteSignIn`).

## [0.11.0] - 2026-11-07

### Added

- Hash sesji w adresie (`url_key` strefy, `Zones\ZoneUrlKey`): ekrany po zalogowaniu pod `/<hash>/<slug>/…`, losowy hash dla sesji (nowy po wylogowaniu), `route()` dokłada go sam (`Http\Middleware\ApplyZoneUrlKey`), a brak albo zły hash to 404 przed logowaniem (`RequireZoneUrlKey`) — utrudnia robotom i linkom spoza sesji; logowanie i trasy publiczne bez zmian, mail o nowym urządzeniu linkuje wtedy do logowania. Domyślnie wyłączony.

## [0.10.0] - 2026-11-07

### Added

- `FreeSlots::on()` i `days()` z opcjonalnym zasobem (terminy tylko na nim, np. na wynajętym gabinecie).

### Changed

- Reguła „rekord nachodzi na okres ważności” w jednym miejscu (`Calendar\ValidityPeriod`) dla kolizji grafiku, najmu i odczytu najmów.

## [0.9.0] - 2026-11-07

### Added

- Najem na żądanie (`Enums\LeaseMode::OnDemand`, `resource_leases.mode`): najemca korzysta z wolnego czasu zasobu w oknach umowy bez wyłączności; grafik wypełniający wolny czas (`resource_schedules.fills_gaps`, `ScheduleInput::$fillsGaps`) nie koliduje z grafikiem zasobu, a wolne terminy omijają inny grafik, okna najmów na wyłączność i rezerwacje; `ResourceLeases::bookingCounts()` — wizyty umowy w okresie do rozliczenia; tablica pokazuje przy nim tylko zapisane wizyty. W plikach instalacji `mode` umowy i `fills_gaps` grafiku.

## [0.8.0] - 2026-11-07

### Added

- Cykl tygodni w kalendarzu (`Calendar\WeekCycle`): grafik (`resource_schedules.week_interval`, `ScheduleInput::$weekInterval`) i okna umowy najmu (`resource_leases.week_interval`, `LeaseInput::$weekInterval`) co 1–8 tygodni, licząc od tygodnia `valid_from`; kolizje tylko przy wspólnych tygodniach, grafik najemcy w cyklu umowy, wolne terminy i tablica tylko w tygodniach cyklu. W plikach instalacji `every_weeks` grafiku i umowy.

## [0.7.0] - 2026-11-07

### Added

- Pliki instalacji: `attributes` organizacji i konta strefy — dowolne atrybuty (np. identyfikatory rejestrowe placówki, numery zawodowe lekarza) zapisywane w `json_attributes` rekordu (`Install\InstallAttributes`), także w istniejącej organizacji i koncie (klucz z pliku zastępuje ten sam klucz, pozostałe zostają; zapis tylko przy zmianie).

## [0.6.0] - 2026-11-07

### Added

- Najem zasobów i kooperacja (docs/baza-danych.md §20): `resource_leases` (`Models\ResourceLease`) — zasób właściciela wynajęty organizacji najemcy z jej podorganizacją kooperacji (`organizations.is_cooperation`), okresem, oknami godzinowymi (`Leases\LeaseWindows`, kilka okien w dniu), poziomami udostępnienia (`Enums\LeaseAccess`: zapis wizyt, podgląd, publiczna tablica) i tokenem tablicy; `Leases\SaveLease` (kolizje `LeaseConflict`, wypowiedzenie skracające grafik najemcy, nowy token tablicy), `Queries\Leases\ResourceLeases` (umowy właściciela, kanały kooperacji), `Leases\Wallboard` (godziny przyjęć bez danych osób). Kalendarz pilnuje najmu: grafik właściciela nie wchodzi w wynajęte okna (`ScheduleConflict::LeasedOut`), grafik najemcy mieści się w umowie (`OutsideLease`), a po końcu umowy nie ma wolnych terminów. Umowy startowe w plikach instalacji (`organizations.<klucz>.leases`, `is_cooperation`).

## [0.5.0] - 2026-11-07

### Added

- Kontrahenci organizacji (docs/baza-danych.md §19): `contractors` z danymi firmy i NIP-em unikalnym w organizacji, osoby kontaktowe (`contractor_contacts`, jeden kontakt główny) i umowy (`contractor_contracts`, `Enums\ContractStatus`); `Contractors\SaveContractor` (normalizacja i sprawdzenie NIP/REGON), `SaveContact`, `SaveContract`, `Queries\Contractors\ContractorSearch` (organizacja i jej przodkowie, nazwa albo początek NIP-u). Polskie identyfikatory `Identifiers\Nip`, `Regon`, `Pesel` z regułami walidacji `Rules\Nip`, `Rules\Regon`, `Rules\Pesel`. `OrganizationUnits::lineage()` — organizacja i jej przodkowie (wspólne dla zasobów i kontrahentów).

## [0.4.0] - 2026-11-07

### Added

- Kalendarz zasobów (docs/baza-danych.md §18): grafik zasobu (`resource_schedules`, `Models\ResourceSchedule`) z wykonawcą — kontem dowolnej strefy — i slotami oraz rezerwacje (`resource_bookings`, `Models\ResourceBooking`, `Enums\BookingStatus`, rodzaj z paczki strefy); `Calendar\SaveSchedule` (kolizje zasobu i wykonawcy, blokada), `FreeSlots` (bez minionych, zajętych i dni wolnych), `BookSlot` (blokada zasobu i wykonawcy przed podwójną rezerwacją), `BookingStatusChange`, `DayBookings`; `Queries\Organizations\OrganizationUnits` (organizacja i jej jednostki). Grafik startowy w plikach instalacji (`organizations.<klucz>.schedule`). Przeniesione z paczki strefy jako mechanizm ogólny.

## [0.3.0] - 2026-11-07

### Added

- Zasoby organizacji (`organization_resources`, docs/baza-danych.md §17): gabinety, sprzęt i inne zasoby organizacji z rodzajem (`Enums\ResourceKind`) i kodem unikalnym w organizacji, model `Models\OrganizationResource`, relacja `Organization::resources()`, odczyt `Queries\Organizations\OrganizationResources` (zasoby organizacji i jej przodków) oraz zasoby startowe w plikach instalacji (`organizations.<klucz>.resources`, zakładane tylko brakujące).
- `Permissions\OrganizationRoles::holders()`: aktywne konta modelu strefy z rolą w danej organizacji (np. lekarze poradni), bez ról globalnych i ról w innych organizacjach.
- `vendor/bin/deploy --fresh`: baza od nowa we wdrażanych środowiskach — `migrate:fresh` (usuwa wszystkie dane) i `db:seed` z plikami instalacji zamiast migracji i `polygon:install` (`remote.sh` z `DEPLOY_FRESH=1`); osobne potwierdzenie dla przed-produkcji i produkcji (także z `--production`, bez terminala odmowa), `--dry-run` opisuje plan.

## [0.2.0] - 2026-11-07

### Added

- Baza danych polygon (tylko tabele bazowe, bez paczek stref): kolumny standardowe (`Database\Columns`, `ColumnNames`, `CodeColumns`), pule id (`IdSlots`), historia zmian triggerami MySQL/SQLite (`History`), tabele strefy `polygon_*` (`ZoneTables`), `Models\MainModel`/`DataModel`, wyrównanie tabeli `users` do standardu oraz słowniki lokalizacji (`locale_currencies`, `locale_languages`, `locale_countries`, `locale_country_language`, `locale_tax_rates`, `locale_exchange_rates`, `locale_holidays`, `locale_measure_units`) z modelami, enumami i seederami uruchamianymi przez `php artisan polygon:localization:seed`; migracje ładuje `PolygonServiceProvider`, ustawienia w `config/polygon.php`, etykiety enumów w `lang/<locale>/enums.php`; opis w `docs/baza-danych.md`.
- Stockowe migracje Laravela (`create_users_table`, `create_cache_table`, `create_jobs_table`) przeniesione z projektu do paczki oraz tabele uprawnień spatie/laravel-permission bez zespołów (`permissions`, `roles`, `model_has_permissions`, `model_has_roles`, `role_has_permissions`) z kolumnami standardowymi i historią; modele `Models\Permissions\{Role,Permission}`, konfiguracja `Permissions\PermissionDefaults`, zależność `spatie/laravel-permission` ^8.3.
- Model `Models\User` (tabela `users` z kolumnami standardowymi, `HasRoles`, soft delete) z fabryką `Database\Factories\UserFactory`, ustawiany jako model providera `users`, gdy projekt nie ma własnego; seeder główny `Database\Seeders\DatabaseSeeder` (słowniki lokalizacji, bez kont i danych demo) zarejestrowany pod nazwą `DatabaseSeeder` dla `php artisan db:seed`.
- Aktor historii zmian: `Database\HistoryActor`, middleware `Http\Middleware\RecordHistoryActor` na końcu grupy `web` (guard `web`, użytkownik, identyfikator żądania) i `Listeners\SetHistoryActorForJob` dla zadań kolejki.
- Konta strefy `polygon`: model `Models\PolygonAccount` (`polygon_accounts`, `Models\MainAuthenticatable`, e-mail szyfrowany z `email_hash` przez `Contracts\BlindIndex` / `Security\HmacBlindIndex`), guard i provider `polygon` (`Zones\PolygonZone`) oraz komenda `php artisan polygon:account:create {email} {name} [--role=*] [--skip-existing]` (akcja `Auth\CreateAccount`); `users` zostaje dla kont frontendu.
- Specyfikacja bazy: odczyty słowników `Queries\Dictionaries` (`DefaultEntries`, `DictionaryList`, `DictionarySearch`, `TaxRatesInForce`, `ExchangeRatesOn`, `HolidaysIn`, `MeasureUnits`), zmiany `Localization\DictionaryManagement` (z `Dictionary`, `DictionaryChangeRejected`), języki interfejsu `Contracts\InterfaceLocales` / `Localization\DictionaryInterfaceLocales`, przejścia stanu wiersza `Database\RecordStatusTransitions` ze zdarzeniem `Events\RecordStatusChanged` (`Auth\AccountActor`), `Database\LikePattern`, etykiety kolumn `lang/<locale>/data.php` (`PackageText::data()`), `APP_DEFAULT_VAT` (`polygon.localization.vat_percent`); wymaga rozszerzenia `bcmath`.
- Pliki instalacji JSON (domyślna konfiguracja systemu): strefy, uprawnienia, role (`*`, `except`, `inherits`) i konta startowe; plik paczki `database/install/polygon.json` (uprawnienia i role strefy administratorów: `guest`, `support`, `owner`, `hero` — root ze wszystkimi uprawnieniami strefy; enumy `Zones\PolygonPermission`, `Permissions\RequiredRole`, etykiety `lang/<locale>/permissions.php`, `roles.php`; konto `support@simplysmart.pl` z rolą `hero` i losowym id poniżej 1000) oraz pliki projektu z `POLYGON_INSTALL_FILES`; `php artisan polygon:install`, `InstallSeeder` w `DatabaseSeeder`, `IdSlots::random()`, opcjonalne id w `CreateAccount`; opis w `docs/instalacja.md`.
- `HolidaysSeeder` (w `LocalizationSeeder`): ogólnokrajowe dni wolne Polski na lata 2026–2027, jak w bazie skeleton13 (dane Nager.Date), bez nadpisywania istniejących i ręcznych wpisów.
- `ExchangeRatesSeeder` (w `LocalizationSeeder`): kursy NBP (tabela A) CHF, EUR, GBP i USD z 2026-10-29 – 2026-11-05, jak w bazie skeleton13, bez nadpisywania istniejących i ręcznych kursów.
- Tłumaczenia: kaskada `Contracts\TextTranslator` / `Translation\CascadeTextTranslator` (paczka → polygon → aplikacja → klucz, bez języka zapasowego) z helperami `text()`, `text_action()`, `text_data()`, `text_file()`, `text_email()` (`Translation\TextGroup`) i formatowaniem `local_money()`, `local_number()`, `local_date()`, `local_day()`, `local_month()` (`Contracts\LocalFormatter`, `Localization\IntlLocalFormatter`); polskie teksty frameworka `lang/pl/{validation,auth,passwords,pagination}.php` wstawiane przez `Translation\CoreTranslationPath`, akcje `lang/{pl,en}/actions.php`; szablon i import tłumaczeń JSON (`TranslationTemplate`, `TranslationImport`, komendy `polygon:translations:export` i `polygon:translations:import`); `PackageText` korzysta z tej samej kaskady; opis w `docs/tlumaczenia.md`.
- Paczki prywatne: `vendor/bin/composer-private [--dry-run] [--root=]` instaluje paczki z git-ignorowanego `private-packages.json` przez `composer.private.json`, więc ich nazwy nie trafiają do publicznego `composer.json`, `composer.lock` ani dokumentacji projektu.
- Wersja aplikacji z CHANGELOG.md: `View\ApplicationVersion::current()` (najnowsze wydanie projektu, np. do plakietki na stronie startowej) i `Deploy\Release\Changelog::latestRelease()`.
- Stawki VAT seedowane tylko dla kraju aplikacji (`APP_COUNTRY`, domyślnie Polska).
- Licencja po polsku (`LICENSE.md`, wersja wiążąca) z tłumaczeniem angielskim (`LICENSE.en.md`) i linkami między nimi; wzór zgłoszenia użytku komercyjnego w `THIRD_PARTY.md`.
- Narzędzia wydań i wdrożeń: `vendor/bin/version-release` (wydanie SemVer z `[Unreleased]` w CHANGELOG.md, `--dry-run`, `--major-confirm`) i `vendor/bin/deploy <projekt>` (przed-produkcja na komputerze deweloperskim, potem po potwierdzeniu produkcja przez SSH; konfiguracje w `infrastructure/deploy/vendors/` projektu), z testami PHPUnit.
- Strefy (bez kontekstu w adresie i wyglądu stref): baza providera `Zones\ZoneServiceProvider`, definicja `ZoneDefinition` z configu (`name`, `slug`, `model`, `session`, `auth`, `texts`, `views`, `mail.views`), rejestr `Contracts\ZoneRegistry`, strefa i konto żądania (`CurrentZone`, `CurrentAccount`), guard i provider dopisywane do config/auth, grupa middleware `zone.<strefa>` z osobną sesją strefy, pliki tras `public.php` / `account.php` / `zone.php` (`AccessTier`), uprawnienia tras `ZonePermission::middleware()` (alias `zone.permission`) i baza modelu kont `Models\ZoneAccount`; opis w `docs/strefy.md`.
- Logowanie stref kodem z e-maila i PIN-em: ustawienie PIN-u przy pierwszym logowaniu, limity i blokady, zaufane urządzenia, wylogowanie (także ze wszystkich urządzeń), blokada ekranu, zmiana PIN-u, zapasowy e-mail i reset PIN-u, maile bezpieczeństwa (`Mail\ZoneMailable` z szablonami paczki strefy), config `polygon.auth`, `ZONE_SESSION_LIFETIME`, teksty `lang/{pl,en}/{sign_in,account,emails}.php` i komenda `polygon:auth:prune` (co godzinę). polygon nie ma widoków: ekrany (`Zones\ZoneView`) i maile podaje paczka strefy.
- Komenda konta dla każdej strefy: `Console\CreateZoneAccountCommand` (`<strefa>:account:create`) i akcja `Auth\CreateZoneAccount`; pliki instalacji paczek stref przez `Install\InstallFiles::add()`.
- Katalog ról każdej strefy w plikach instalacji (sekcja główna `roles`, uprawnienia `[]` albo `"*"`, strefa nadaje własne): w pliku paczki `guest`, `support`, `owner`, `hero` oraz `registration`, `doctor`, `accountant`, `analyst`, `manager` (enum `Permissions\BaseRole`, etykiety `polygon::roles.<rola>`); dostaje go każda zarejestrowana strefa z kontami.
- Organizacje: tabele `organizations` (drzewo, departamenty, nazwa skrócona, kolor, dane firmy z krajem), `organization_unit_types` (12 typów domyślnych z polami podorganizacji) i `organization_members` (członkostwo kont stref, niezależne od ról), z historią; modele `Models\{Organization,OrganizationUnitType,OrganizationMember}`, relacje w traitach (`ZoneAccount::organizations()`), etykiety kolumn pl/en, akcja `Organizations\OrganizationMembership`, odczyty `Queries\Organizations\{ActiveMemberships,ActiveOrganizations}`, seedery `OrganizationsSeeder` (`php artisan polygon:organizations:seed`, także w `db:seed`); opis w `docs/baza-danych.md` §16.
- Organizacja hero „Simplysmart” (`Organization::HERO_ID` = 1, `HeroOrganizationSeeder` w `db:seed`): konta z rolą `hero` (komenda konta, pliki instalacji) zostają jej członkami, jej członek może pracować w kontekście każdej aktywnej organizacji, a frontend stref jej nie pokazuje (scope `visible()`).
- Kontekst organizacji konta zalogowanego w strefie: `Contracts\CurrentOrganization` (wybór w sesji strefy, domyślnie organizacja hero dla hero albo najstarsze członkostwo; `visible()`, `contexts()` bez organizacji hero, `choose()`), trasa `<strefa>.account.organization.switch` (`POST account/organization`, pole `organization` = token) i teksty `account.organization.*`; opis w `docs/strefy.md`.
- Manifest wdrożeniowy: `vendor/bin/composer-private --deploy [--dry-run]` buduje `composer.deploy.json` i `composer.deploy.lock` (paczki z repozytoriów `path`, także prywatne, z ich repozytoriów git `origin`; `Deploy\PrivatePackages\DeployLock`, `DeployManifest`), a `vendor/bin/deploy <projekt>` tworzy go na nowo przy każdym wdrożeniu, kopiuje do przed-produkcji, wysyła na serwer (`scp`) i instaluje z niego paczki (`DEPLOY_COMPOSER_MANIFEST` w `remote.sh`); projekt bez paczek `path` instaluje dalej z `composer.lock`.
- Plik instalacji projektu przy wdrożeniu: `vendor/bin/deploy <projekt>` kopiuje `infrastructure/deploy/vendors/<projekt>.json` (konta, role, uprawnienia; poza repozytorium) do przed-produkcji i na serwer jako `storage/app/<projekt>.install.json`, a `remote.sh` po migracjach uruchamia przy każdym wdrożeniu `php artisan polygon:organizations:seed` (typy jednostek, organizacja hero) i `php artisan polygon:install` (pliki paczek, `POLYGON_INSTALL_FILES` i ten plik).
- Organizacje w plikach instalacji: sekcja główna `organizations` (klucz z pliku w `json_attributes.install_key`, nazwa, nazwa skrócona, organizacja nadrzędna, typ jednostki po kodzie, departament, dane firmy) i `accounts[].organizations` — konto zostaje członkiem (personelem) organizacji; instalacja zakłada tylko brakujące organizacje (rodzic przed dzieckiem, bez cykli) i tylko dopisuje członkostwa (`Install\InstallOrganization`, `InstallOrganizations`).
- Organizacja hero jako root w plikach instalacji: `"parent": "simplysmart"` (`Organization::HERO_KEY`) wpina organizację pod niewidoczną we frontendzie organizację hero; klucz jest zarezerwowany (nie do zdefiniowania ani przypisania kontu).
- Typ jednostki „Siedziba” (`siedziba`, prefiks `SIE-`, pierwszy na liście) w `OrganizationUnitTypeSeeder`; istniejące bazy dostają go przy najbliższym `db:seed` (`polygon:organizations:seed`).
- Seedery paczek: rejestr `Database\PackageSeeders` — paczka dopisuje swój seeder w providerze, a `db:seed` uruchamia go po seederach bazowych polygon (`DatabaseSeeder::BASE`).
- Klucz komunikatu po przekierowaniu `Http\StatusMessage::KEY` dla kontrolerów i widoków paczek stref; wspólna baza komend `polygon:<obszar>:seed` (`Console\SeedCommand`).
- Konfiguracja wdrożenia w katalogu projektu: `vendor/bin/deploy <projekt>` czyta `infrastructure/deploy/vendors/<projekt>/<projekt>.env` (i plik instalacji `<projekt>.json` z tego katalogu), a gdy go nie ma — dotychczasowy układ płaski `infrastructure/deploy/vendors/<projekt>.env`; lista dostępnych projektów obejmuje oba układy.
- `vendor/bin/deploy --with-push` wypycha też paczki z repozytoriów path wymagane przez projekt (przed projektem, `git push --set-upstream origin HEAD`), a `--dry-run --with-push` je wymienia; niewypchnięte commity paczki są wykrywane także bez gałęzi śledzonej (commity nieobecne w żadnej gałęzi `origin`).
- Role konta per organizacja: zespoły spatie/laravel-permission, w których zespół to organizacja — migracja `add_organization_to_permission_tables` (`organization_id` w `roles`, `model_has_roles`, `model_has_permissions`; dotychczasowe przypisania zostają globalne), `Permissions\OrganizationRoles` (nadawanie i odczyt ról w organizacji) i `Http\Middleware\UseOrganizationPermissions` w grupie strefy (role i uprawnienia liczą się w bieżącej organizacji; hero i konta bez organizacji — role globalne). W plikach instalacji `accounts[].organizations` może być obiektem `{"<organizacja>": ["<rola>"]}` (np. właściciel w jednej organizacji, lekarz w drugiej), a `roles` konta z organizacjami trafiają do każdej z nich.
- Marka simplysmart w `src/Brand/`: logotyp (SVG, czarny) z wersjami PNG na jasne i ciemne tło (800/1600/2400 px) i sygnet „S” 1024×1024 na jasne i ciemne tło; zasady użycia w `src/Brand/README.md`.
- `docs/deploy.md`: środowisko serwera — wzorcem jest `infrastructure/deploy/vendors/<projekt>/<projekt>.env.production` przenoszony ręcznie na serwer jako `.env.production` (deploy go nie wysyła) — oraz kolejka i worker: maile logowania i bezpieczeństwa idą przez kolejkę, z `QUEUE_CONNECTION=database` potrzebny jest worker z crona (deploy go nie uruchamia), z przykładem i diagnozą.
- `vendor/bin/deploy`: niewypchnięte commity projektu są wykrywane jak w paczkach — commity nieobecne w żadnej gałęzi `origin`, także bez gałęzi śledzonej — a `--with-push` wypycha projekt przez `git push --set-upstream origin HEAD`; plan (`--dry-run`) przypomina o ręcznym przeniesieniu `.env.production` i o workerze kolejki.

### Changed

- Instalator podzielony według odpowiedzialności: `Install\Installer` tylko koordynuje, organizacje zapisuje `Install\OrganizationInstaller` (stała `INSTALL_KEY` przeniesiona z `Installer`), strefy z uprawnieniami, rolami i kontami — `Install\ZoneInstaller`; sekcję organizacji pliku czyta `Install\InstallOrganizationParser`, pojedyncze wartości `Install\InstallValues` (wzorce `PERMISSION_PATTERN`, `ROLE_PATTERN`); błędy połączonych plików przez `InvalidInstallFile::merged()`.
- Role w organizacji z pliku instalacji nadaje `OrganizationRoles::assignIn()`: organizacja bez całkowitego id to `LogicException`, a nie ciche nadanie ról globalnych.
- `Http\Middleware\UseOrganizationPermissions` przełącza zespół spatie przez publiczne `OrganizationRoles::within()` (jedno miejsce przełączania zespołu i odświeżania ról konta).
- Stała `OrganizationUnitType::CODE` zamiast literału `'code'` w modelu, seederze typów jednostek i instalatorze.
- Migracje tworzą tylko schemat, a dane referencyjne dają wyłącznie seedery: jednostki miar wczytuje `MeasureUnitsSeeder` w `db:seed` / `polygon:localization:seed` (nie migracja tabeli). Seedery leżą w `database/seeders/` (przestrzeń nazw `Simplysmart\Polygon\Database\Seeders` bez zmian, osobne mapowanie PSR-4).
- Paczka nie jest już tylko deweloperska: projekty instalują ją w `require` (migracje i modele działają na serwerach); wymaga rozszerzeń `intl` i `bcmath`.
- Strefa `polygon` rejestruje się przez mechanizm stref (`Providers\PolygonZoneServiceProvider`, config `polygon.zone`, `POLYGON_SLUG`); `PolygonAccount` dziedziczy po `ZoneAccount`, `Auth\CreateAccount` zastępuje `Auth\CreateZoneAccount`, a `polygon:account:create` to podklasa `CreateZoneAccountCommand`.
- Pliki instalacji przyjmują każdą zarejestrowaną strefę z kontami (zamiast `InstallFileParser::SUPPORTED_ZONES`), a konta zakładają modelem strefy.
- `RecordHistoryActor` zapisuje strefę żądania i konto z jej guarda (poza strefą nadal guard `web`).

## [0.1.0] - 2026-11-06

### Added

- Szkielet paczki `simplysmart/polygon`: `PolygonServiceProvider` z auto-discovery, Pint (PER, `strict_types`, nagłówek licencji), PHPStan (poziom `max`).
