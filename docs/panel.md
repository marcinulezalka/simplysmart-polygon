# Panel zarządzania

Panel zarządzania to ekrany własnej strefy `polygon` po zalogowaniu (`/polygon/dashboard`, trasy w `src/routes/zone.php`).
Strona startowa po zalogowaniu to pulpit (`Panel\PanelZoneHome`, klucz `home` configu `polygon.zone`). Wygląd to Material
Design 3 (docs/assety.md → „Motyw Material Design”), layout `polygon::layouts.panel` (`resources/scss/polygon/panel.scss`,
`resources/js/panel.js`, wejścia Vite w `Panel\PanelAssets`).

## Layout

- Górny pasek aplikacji: przycisk szuflady (tylko poniżej 840 px i z JS), nazwa aplikacji (od 600 px), pole wyszukiwania
  (gdy jest trasa `polygon.search`), tryb koloru i rozmiar tekstu (z JS, od 600 px), bezpieczeństwo konta, awatar konta
  z odnośnikiem do profilu (`Panel\PanelScreen::avatar()`) i wylogowanie.
- Szuflada nawigacji z grupami sekcji (`Panel\PanelGroup`). Klasy okna M3: poniżej 840 px szuflada modalna z tłem
  przyciemniającym (Escape i kliknięcie poza nią zamykają, fokus na bieżącej sekcji), bez JS stoi nad treścią; od 840 px
  stoi obok treści.
- Treść: `@section('title')` (nagłówek h1 i `<title>`) i `@section('content')`. Odnośnik „Przejdź do treści” prowadzi do
  `#pg-panel-content`.
- Kontroler ekranu dokłada dane layoutu: `...$screen->data($request)` (`Panel\PanelScreen`: `navigation` — sekcje
  pogrupowane, `sections` — lista widocznych sekcji). Ekran konta wspólny dla stref (np. profil) ich nie przekazuje —
  layout bierze wtedy `navigation` z `PanelScreen` sam.

## Sekcje i uprawnienia

Sekcje są w `Panel\PanelNavigation` (trasa, ikona z `View\IconPaths`, grupa; etykiety i opisy w
`polygon::panel.sections.*`). Nawigacja (`Navigation\ZoneNavigation`) pokazuje sekcję, gdy jej trasa istnieje i konto może
ją otworzyć w bieżącym kontekście — uprawnienia czyta z middleware trasy (`Zones\ZonePermission::middleware()`), więc
sekcja nie powtarza ich drugi raz. Nowy ekran wystarczy dodać w `routes/zone.php` z uprawnieniem z
`Zones\PolygonPermission`; sekcja pojawi się w szufladzie i jako karta pulpitu. Sekcja jest bieżąca na swojej trasie i na
trasach z jej prefiksem (`organizations.index` → `organizations.*`).

`Navigation\ZoneNavigation` jest ogólny: paczka strefy może z niego zbudować własną nawigację według uprawnień tras.

## Konfiguracja systemu

Pulpit zaczyna się listą konfiguracji (`Panel\Setup\SetupChecklist`): zadania `Panel\Setup\SetupStep` w kolejności
wykonywania, każde z łączem do sekcji, w której się je wykonuje, tylko gdy konto może ją otworzyć. Stan wynika z danych
(`Panel\Setup\SetupProgress`), bez zapisanego postępu: instalacja (zawsze), drugi administrator, kursy włączonych
walut obcych z ostatnich 7 dni, święta bieżącego roku i stawki VAT każdego włączonego kraju, włączony typ jednostki,
organizacja poza operatorem, właściciel w każdej strefie z rejestru właścicieli, opublikowane wszystkie dokumenty
prawne i brak oczekujących próśb o aktualizację słowników. Gdy wszystko jest zrobione, lista się zwija.

## Ikony

`<x-polygon::icon name="…" />` rysuje ikonę konturową 24 × 24 z `View\IconPaths` (ozdobną, `aria-hidden`); nazwę czynności
niesie etykieta elementu. Nieznana nazwa daje pustą ikonę.

## Komunikaty

Akcje sekcji wracają przekierowaniem z komunikatem `Http\StatusMessage::KEY` (alert sukcesu nad treścią) albo z błędami
walidacji (alert z pierwszym błędem, pole oznaczone przy formularzu). Przyciski zmian widzi tylko konto z uprawnieniem
`*.manage` (`PanelScreen::can()`); trasy zmian są dodatkowo chronione middleware i limitem żądań (`throttle:60,1`,
pobieranie z serwisów zewnętrznych `throttle:6,1`).

## Wyszukiwarka

`/polygon/search?q=…[&scope=…]` (`Http\Controllers\Panel\SearchController`, każde konto panelu, `throttle:60,1`): pole
w górnym pasku i ekran wyników. `Panel\Search\PanelSearch` szuka od 2 znaków w zakresach `Panel\Search\SearchScope`,
do których konto ma uprawnienie (`SearchScope::permission()`): sekcje panelu widoczne dla konta (etykieta i opis),
organizacje (`organizations.view`: nazwa, skrót, NIP, miasto), administratorzy (`accounts.view`: imię i nazwisko albo
pełny adres e-mail — adresy są w bazie tylko jako skrót) oraz kraje, języki i waluty (`dictionaries.view`: kod, nazwa
i tłumaczenia). Bez zakresu ekran pokazuje po 5 wyników z każdego niepustego zakresu z łączem „Więcej”, z zakresem — do
50 i łącze do pełnej listy (np. lista administratorów albo zakładka słownika z tym samym tekstem).

Źródło danych to `Panel\Search\SearchSource` (zakresy i `search()` dające `SearchResultGroup` z `SearchResult`);
uprawnień nie sprawdza — robi to wyszukiwarka. Nowy zakres: przypadek `SearchScope` z uprawnieniem, ikoną i etykietą
(`polygon::panel.search.scopes.*`) oraz źródło dołożone w konstruktorze `PanelSearch`.

## Zadania

`/polygon/tasks` (`Http\Controllers\Panel\TaskController`, każde konto panelu — tylko własne zadania, cudze dają 404):
osobista lista TODO konta (`Tasks\AccountTasks`, tabela `account_tasks`, docs/baza-danych.md §24). Zadanie dostaje
kolejny numer w koncie (`#12`), ma stan (`Enums\TaskStatus`), opcjonalny tytuł, opis i termin (po terminie plakietka
błędu) oraz linki do commitów. Na karcie: okrągły przełącznik „wykonane” (`aria-pressed`), „Rozpocznij” (otwarte → w
toku), „Do sprawdzenia” z linkami do commitów (jeden adres https w wierszu, najwyżej 10) i „Zmień” z formularzem treści
i usunięciem; formularze są w `<details>`, więc działają bez JS. Lista pokazuje niewykonane (do sprawdzenia na końcu)
i 20 ostatnio wykonanych.

Strefa paczki może dać swoim kontom tę samą listę we własnym ekranie: `AccountTasks` i `Queries\Tasks\AccountTaskList`
z właścicielem `Tasks\TaskOwner::of($zone, $account)` (konto z identyfikatorem liczbowym); `AccountTasks::add()` przyjmuje
też adres strony, z której zadanie zapisano, opcjonalny rodzaj (`Enums\TaskKind`: zwykłe / poprawka / błąd — plakietka
obok stanu, gdy inny niż zwykłe) i dane formularza strony w chwili zgłoszenia (para nazwa/wartość, rozwijane pod
adresem strony). Wszystko to leży w kolumnie `json_attributes`, bez osobnych kolumn w tabeli.

## Profil konta

`/polygon/account/profile` (`Http\Controllers\Account\ProfileController`, ekran `ZoneView::Profile`, widok
`polygon::account.profile`, każde konto panelu): imię i nazwisko, adres e-mail tylko do odczytu (zmienia go administrator),
i język interfejsu, gdy włączonych jest kilka (`Profile\AccountLocale`; „Domyślny” — język aplikacji). Wybrany język
stosuje na kolejnych ekranach `Http\Middleware\ApplyAccountLocale` (część `AccessTier::Authenticated`, także daty Carbon
i maile wysyłane w żądaniu).

Awatar (`Http\Controllers\Account\AvatarController`, `Profile\AccountAvatar`, trasy `account.avatar` (GET)
i `account.avatar.update` (PUT, limit `polygon.sign-in`) w każdej strefie z logowaniem): jeden formularz z inicjałami
(jedna albo dwie litery), kolorem etykiety (`#RRGGBB`, domyślnie `#0F766E`), zdjęciem PNG, JPEG albo WebP do 2 MB (typ
z zawartości pliku) i polem „Usuń zdjęcie”. Wszystko w `json_default_settings.avatar` (`initials`, `color`, `photo`,
`photo_mime`); zdjęcie zaszyfrowane (`Files\EncryptedFiles`, dysk `POLYGON_ENCRYPTED_DISK`, domyślnie `local`, katalog
`avatars/`, plik `*.enc`), nowe usuwa poprzednie. Podgląd widzi tylko zalogowany właściciel (adres bez identyfikatora
konta, z wersją pliku w `v`, prywatny cache na rok, `nosniff` i `default-src 'none'`). Bez zapisanych inicjałów —
`Support\Initials::of()`: pierwsza litera pierwszego i ostatniego słowa nazwy, bez nazwy — adresu e-mail. Nazwy pól
formularza to stałe `AccountAvatar::FIELD_*`, więc strefa z własnym profilem używa tych samych tras.

Wygląd konta (`Http\Controllers\Account\AppearanceController`, trasy `account.appearance` i `account.appearance.reset`
każdej strefy z logowaniem): tryb kolorów i rozmiar tekstu z przełączników w górnym pasku (JSON) albo z karty „Wygląd”
na profilu (bez JS i na wąskim ekranie, gdzie przełączników w pasku nie ma). Zapisany na koncie wygląd ma po zalogowaniu
pierwszeństwo przed ciasteczkami (docs/assety.md → „Tryby kolorystyczne”); „Przywróć ustawienia przeglądarki” go usuwa.

Trasy profilu (`account.profile`, `account.profile.update`) ma każda strefa, która poda widok `profile` (ekran opcjonalny — `ZoneDefinition::hasView()`);
widok dostaje `zone`, `account`, `avatar` (`Profile\AvatarData`), `hasPhoto`, `locales` (kod → nazwa;
puste przy jednym języku; zapis w `json_default_settings.locale`), `currentLocale`, `defaultLocale`, `theme`, `fontSize`, `hasAppearance`.

## Strefy i konta

`/polygon/zones` (`zones.view`): strefy z logowaniem (`Panel\ManagedAccounts`) z adresem i liczbą kont.
`/polygon/zones/{strefa}/accounts` (`accounts.view`): konta strefy po 25 od najnowszych, wyszukiwanie po fragmencie nazwy
albo całym adresie e-mail (adres jest szyfrowany — tylko przez `email_hash`), stan konta (aktywne, bez PIN-u,
zablokowane, wyłączone) i ostatnie logowanie. Akcje (`accounts.manage`, `Panel\AccountAction`): usunięcie PIN-u,
odblokowanie i wyłączenie — przycisk tylko, gdy akcja coś zmienia. Każda kończy sesje konta i zapisuje
`access_revoked` w jego dzienniku bezpieczeństwa (`Auth\AccountAdministration`). Własnego konta panel nie zmienia,
a konto innego administratora (strefa `polygon`) — tylko z `users.manage` i kompletem jego uprawnień
(`Panel\AdministratorGuard`, `Permissions\PermissionCoverage`).

## Właściciele stref

`/polygon/owners` (`owners.view`): strefy z rejestru `Permissions\ZoneOwnerProvisioners` (paczka strefy dopisuje się
w providerze — docs/strefy.md) z właścicielami, czyli kontami z rolą `owner`, ich organizacją albo całą strefą i stanem
konta (`Queries\Accounts\ZoneOwners`). Założenie właściciela (`owners.assign`) przechodzi przez
`Contracts\ZoneOwnerProvisioner` strefy docelowej, więc panel nie zna jej klas. Domyślny
`Permissions\DefaultOwnerProvisioner` bierze istniejące konto o tym adresie albo zakłada nowe (bez PIN-u), dopisuje je
do organizacji i nadaje rolę `owner` w niej; bez organizacji — rolę w całej strefie, chyba że strefa pracuje
w kontekstach organizacji (`role_contexts`), wtedy organizacja jest wymagana. Nadanie roli trafia do dziennika
bezpieczeństwa konta (`role_assigned` z aktorem).

## Administratorzy

`/polygon/administrators` (`accounts.view`): konta strefy `polygon` z rolami (etykiety `ZoneDefinition::roleLabel()`).
Nowe konto z rolą (`users.manage`) loguje się kodem z e-maila i ustawia PIN przy pierwszym logowaniu. Nadanie
i odebranie roli (`roles.manage`) przechodzi przez `Permissions\RoleAssignment`: tylko role, których wszystkie
uprawnienia ma nadający (rolę hero nada tylko konto z kompletem), nigdy na własnym koncie; odebranie kończy sesje konta.
Zmiany ról trafiają do dziennika bezpieczeństwa konta (`role_assigned`, `role_revoked` z aktorem,
`Permissions\Events\ZoneRoleChanged`).

## Organizacje

`/polygon/organizations` (`organizations.view`): drzewo wszystkich organizacji, także wyłączonych
(`Queries\Organizations\OrganizationList::tree()`), z NIP-em, miejscowością, liczbą członków i stanem. Karta organizacji
`/polygon/organizations/{token}` pokazuje dane w grupach (podstawowe z organizacją nadrzędną i kolorem, identyfikatory,
kontakt, adres) i członków ze wszystkich stref (`Queries\Organizations\OrganizationMembers`). Bez
`organizations.manage` pola są tylko do odczytu.

Zmiany (`organizations.manage`) przechodzą przez `Organizations\OrganizationManagement`; walidacja to
`Organizations\OrganizationForm` (NIP z sumą kontrolną i normalizacją, REGON 9 albo 14 cyfr, KRS 10 cyfr, kod pocztowy
00-000, kraj spośród aktywnych krajów słownika, kolor `#RRGGBB`):

- założenie organizacji, także pod wskazaną (bez e-maila do faktur dostaje e-mail organizacji);
- zmiana danych i miejsca w drzewie: organizacja nadrzędna musi być aktywna i nie może być departamentem ani częścią
  gałęzi zmienianej organizacji; departament zostaje pod swoją jednostką;
- wyłączenie i włączenie (`RecordStatus::Blocked` i z powrotem `Active`); organizacji operatora (`Organization::HERO_ID`)
  nie można wyłączyć ani przenieść.

Organizacji się nie usuwa. Odrzuconą zmianę (`OrganizationChangeRejected`) panel pokazuje jako błąd formularza.

Pole „Typ jednostki” wybiera typ z włączonych typów (`Organizations\OrganizationUnitTypeManagement::assign()`);
dotychczasowy wyłączony typ zostaje do wyboru.

Członkowie na karcie (`organizations.manage`, `Organizations\OrganizationMemberChanges`): tabela pokazuje role członka
w tej organizacji. „Dodaj członka” dołącza istniejące konto wybranej strefy (strefy z logowaniem) po adresie e-mail do
aktywnej organizacji. Odłączenie odbiera też role konta w tej organizacji (wpisy `role_revoked` z aktorem w dzienniku
bezpieczeństwa konta) i kończy jego sesje. Własnego konta i konta innego administratora bez kompletu jego uprawnień
panel nie odłącza (`Panel\AdministratorGuard`). Członków organizacji operatora wyznacza rola hero, więc jej lista jest
tylko do odczytu.

Logo w mailach (`#org-logo` na karcie, `Http\Controllers\Panel\OrganizationLogoController`,
`Organizations\OrganizationLogo`): PNG albo JPEG do 512 KB (`organizations.manage`), na dysku
`POLYGON_ORGANIZATION_LOGO_DISK` (domyślnie `local`) w `organizations/<token>/`, ścieżka w `json_attributes.logo`;
podgląd `organizations.logo` z `organizations.view`. Jednostka bez własnego logo używa logo najbliższej organizacji
nadrzędnej — karta mówi której. Logo trafia do maili wysyłanych w imieniu organizacji (docs/strefy.md → „Maile”).

Pola dodatkowe (`#org-attributes` na karcie, `<x-polygon::attributes-editor>`, docs/assety.md → „Pola dodatkowe”):
własne pary nazwa i wartość organizacji, opcjonalnie w grupach, zapisywane razem z danymi firmy
(`organizations.manage`); bez tego uprawnienia karta pokazuje je tylko do odczytu.

## Typy jednostek

`/polygon/settings/unit-types` (`settings.view`, zmiany `settings.manage`): słownik `organization_unit_types` —
nazwa, kod z nazwy (stały, unikalny także wśród usuniętych), prefiks numeru jednostki (wielkie litery, cyfry i `/ . -`),
ikona z `Models\Organization::ICONS` (ikony w `View\IconPaths`), struktura wewnętrzna i widoczność nowych jednostek
w publicznym grafiku, z liczbą jednostek. Wyłączony typ znika z wyboru, a jednostki go zachowują
(`Organizations\OrganizationUnitTypeManagement`, `Queries\Organizations\OrganizationUnitTypeList`).

## Dziennik zdarzeń

`/polygon/audit` (`audit.view`): zdarzenia kont wszystkich stref z tabeli dziennika (kanały bezpieczeństwa, powiadomień
i API; bez historii wierszy), od najnowszych po 50 (`Queries\EventLog\AuditEvents`). Filtry: strefa, kanał, typ
zdarzenia i zakres dat (`Queries\EventLog\AuditFilters`, błędna data jest pomijana). Wiersz pokazuje konto (także
usunięte; nieznane jako `#id`), opis zdarzenia (`StoredEvents::label()`), kanał i adres IP. Filtr dat korzysta z indeksu
`account_events_created_at_index`.

## Słowniki

`/polygon/settings/dictionaries/{zakładka}` (`dictionaries.view`, zmiany `dictionaries.manage`), zakładki w
`Panel\DictionaryTab`:

- **Kraje, Języki, Waluty** — wyszukiwanie po nazwie i kodzie, włączanie i wyłączanie wpisu (wpisu domyślnego nie da się
  wyłączyć — `DictionaryManagement`).
- **Kursy walut** — filtr waluty, tabela stronicowana (50 na stronę), kurs ręczny na dzień bez kursu NBP, pobranie tabeli A
  z 31 dni wstecz; usunąć można tylko kurs ręczny.
- **Święta** — kraj i rok, dzień wolny ręczny, pobranie świąt ogólnokrajowych z Nager.Date (wpisów ręcznych nie zmienia);
  usunąć można tylko wpis ręczny.
- **Stawki VAT** — stawki kraju z okresem obowiązywania; nowa stawka podstawowa kończy poprzednią, istniejącą stawkę
  kończy się datą „Obowiązuje do”.
- **Jednostki miar** — podgląd jednostek kraju (`Queries\Dictionaries\MeasureUnits`, dane z `MeasureUnitsSeeder`):
  symbol na dokumentach, nazwa w języku interfejsu, rodzaj (`Enums\MeasureUnitKind`), kod UN/ECE Recommendation 20 i stan.
- **Tłumaczenia** (`TranslationController`, języki z `Translation\TranslationLanguages`) — włączone języki poza
  źródłowym (domyślnym) z postępem uzupełnienia i pobraniem szablonu JSON, eksport wszystkich języków w jednym pliku,
  pusty szablon nowego języka (pobrania z `dictionaries.view`); przesłanie do 10 plików JSON (`dictionaries.manage`) —
  każdy język w pliku musi być włączony, inaczej nic nie jest zapisywane (docs/tlumaczenia.md).
- **Leki (RPL)** (`MedicinalProductController`) — Rejestr Produktów Leczniczych (docs/baza-danych.md §26): stan
  ostatniej synchronizacji (wspólny fragment `panel.dictionaries._sync-status` — stan, inicjator, czas, wynik albo błąd),
  wyszukiwanie po nazwie, substancji, kodzie ATC i GTIN opakowania, filtr aktywne / wycofane, tabela stronicowana
  (50 na stronę); „Synchronizuj teraz” (`dictionaries.manage`, `throttle:6,1`) wysyła przebieg „administrator” do kolejki,
  drugi przy trwającym przebiegu odrzuca.
- **ICD-10** (`IcdController`) — słownik klasyfikacji chorób (docs/baza-danych.md §26): ten sam wspólny fragment stanu
  synchronizacji, wyszukiwanie po kodzie albo nazwie, filtr aktywne / wycofane, tabela stronicowana (50 na stronę);
  „Synchronizuj teraz” jak RPL oraz import pliku (dodaje i zmienia kody, niczego nie wycofuje) — oba
  `dictionaries.manage`. Przy imporcie odnośnik do wyszukiwarki ICD-10 w Rejestrze Systemów Kodowania Centrum
  e-Zdrowia (rsk3.ezdrowie.gov.pl, nowe okno) — stamtąd administrator pobiera eksport (ZIP albo sam XML) i wgrywa go
  bez rozpakowywania; działa też własny plik CSV (`Icd\IcdImporter` rozpoznaje format po zawartości pliku). Plik
  z udanego importu zostaje na dysku `local` pod `polygon/icd10-imports/` (nazwa: data i godzina importu plus
  oryginalna nazwa pliku) — do późniejszej weryfikacji, co dokładnie trafiło do bazy; plik, którego nie udało się
  zaimportować, nie jest archiwizowany.

Jeden kontroler na słownik w `Http\Controllers\Panel\Dictionaries`: `CountryController`, `LanguageController`,
`CurrencyController` (lista i włączanie — wspólne `EntryDictionary`), `ExchangeRateController`, `HolidayController`,
`TaxRateController`, `MeasureUnitController`, `TranslationController`, `MedicinalProductController` i `IcdController`. Każda zakładka ma własną trasę
`dictionaries.<zakładka>` (`DictionaryTab::routeName()`), a `dictionaries.index` (`/polygon/settings/dictionaries`) to
kraje. Widok, uprawnienie do zmian, powrót do zakładki po zmianie i wybór kraju daje `DictionaryScreen`. Widoki zakładek:
`polygon::panel.dictionaries.<zakładka>`.

## Zgody cookies

`/polygon/settings/consents` (`settings.view`): rejestr zgód na cookies ze strony startowej (tabela `cookie_consents`,
`Models\CookieConsent`) — dowód zgody (RODO art. 7 ust. 1) bez adresów IP i danych osobowych. Pasek zgody
(`resources/js/cookie-consent.js`) zapisuje w ciasteczku `Consent\ConsentCookie` losowy identyfikator zgody (UUID, pole
`id`) i każdą decyzję (akceptacja wszystkich, tylko niezbędne, własny wybór — `Enums\ConsentDecision`) wysyła do
`polygon.consent.record` (limit 20 na minutę). `Consent\ConsentRegistry` przyjmuje tylko UUID i bieżącą wersję zgody
(`ConsentCookie::VERSION`), a kategoria niezbędna jest zawsze w zgodzie. Ekran pokazuje decyzje i kategorie z ostatnich
30 dni (`Queries\Consent\ConsentStatistics`) i wpisy od najnowszych z wyszukiwaniem po identyfikatorze, który osoba
znajdzie w swoim ciasteczku. Wpisy starsze niż `polygon.consent.retention_days` (domyślnie 365,
`POLYGON_CONSENT_RETENTION_DAYS`) usuwa codziennie `polygon:consent:prune`.

## Prośby o aktualizację słowników

`/polygon/settings/dictionary-updates` (`dictionaries.view`, decyzje `dictionaries.manage`): lista próśb stref
(docs/baza-danych.md §14) z liczbą oczekujących; zatwierdzenie wysyła zadanie aktualizacji do kolejki, odrzucenie kończy
prośbę. Decyzję podejmuje się raz. Słownik wspólnego silnika synchronizacji (`Contracts\SyncableDictionary`, np.
RPL albo ICD-10) wykonuje się jako przebieg „prośba” ze strefą i kontem prośby; gdy inny przebieg tego słownika trwa, prośba kończy
się jako nieudana i strefa może wysłać nową (docs/baza-danych.md §26).

## Dokumenty prawne

`/polygon/settings/legal/{dokument}` (`settings.view`, zmiany `settings.manage`), zakładki według
`Enums\LegalDocumentType` (polityka cookies, polityka prywatności, RODO). Formularz zapisuje szkic tytułu i treści
w każdym języku aplikacji (treść w edytorze WYSIWYG `<x-polygon::rich-text>`, zapis w Markdown — docs/assety.md →
„Edytor treści”); „Opublikuj” zamienia szkic w kolejną wersję, gdy ma tytuł i treść w języku
domyślnym. Pod formularzem lista opublikowanych wersji z oznaczeniem bieżącej (docs/baza-danych.md §23).

Opublikowane wersje mają publiczną stronę w M3 bez logowania: `/polygon/dokumenty/{privacy|cookies|gdpr}` (bieżąca)
i `/polygon/dokumenty/{dokument}/{wersja}` (wcześniejsza, z ostrzeżeniem i odnośnikiem do bieżącej) — trasa
`polygon.legal.show`, `Http\Controllers\Legal\ShowLegalDocumentController`. Strona ma spis treści z nagłówków `##`
(`Legal\LegalDocumentHtml`, Markdown jak w edytorze, bez surowego HTML-a), listę wersji i odnośniki do pozostałych
opublikowanych dokumentów; treść w języku żądania, a bez niej w języku domyślnym. Szkic i dokument bez opublikowanej
wersji dają 404. Strefy linkują tę trasę z kart logowania i stopek. Tytuł wersji na liście w panelu prowadzi do jej
strony.

## Zgłoszenia sygnalistów

`/polygon/whistleblowing` (`whistleblowing.manage` + rola `whistleblowing` w bieżącej organizacji): rejestr zgłoszeń
wewnętrznych organizacji z terminami (przekroczone wyróżnione) i karta zgłoszenia z działaniami. Szczegóły:
docs/baza-danych.md §25.

