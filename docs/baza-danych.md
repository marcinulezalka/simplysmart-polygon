# Baza danych i modele

> **Status:** zaimplementowane są kolumny standardowe (`Database\Columns`), pule id (`Database\IdSlots`), historia
> zmian (`Database\History`, triggery MySQL/MariaDB i SQLite, aktor zmian `Database\HistoryActor`), `Models\DataModel` (token, soft delete, casty,
> checksum, scope'y, przejścia stanu `RecordStatusTransitions`, etykiety kolumn), krótkie tłumaczenia `json_i18n` (`HasI18n`), tabele strefy `polygon_*` (`Database\ZoneTables`),
> stockowe tabele Laravela (`users`, `cache`, `jobs`) z wyrównaniem `users` do standardu, słowniki lokalizacji
> z seederami (§14), tabele uprawnień spatie/laravel-permission z zespołami — zespół to organizacja (§15) oraz organizacje z typami jednostek
> i członkostwem kont (§16), zasoby organizacji (§17), kalendarz zasobów (§18) oraz kontrahenci (§19). Warstwa nie obejmuje audytu, cookies, dokumentów prawnych
> ani widoków.

Silniki: MySQL 8 / MariaDB i SQLite (testy, lokalnie). Zasady obowiązują każdą tabelę danych aplikacji.

## 1. Jedno miejsce schematu

- Migracje **wszystkich** tabel bazowych leżą w paczce: `src/database/migrations/`, ładowane przez `Providers\DatabaseServiceProvider`
  (`loadMigrationsFrom`) — także stockowe migracje Laravela (`create_users_table`, `create_cache_table`,
  `create_jobs_table`, nazwy jak w szkielecie, więc istniejące bazy uznają je za wykonane). Projekt nie ma własnych
  `database/migrations/` ani `database/seeders/`; tabelę `migrations` tworzy sam Laravel.
- Tabelę `users` wyrównuje do standardu migracja `add_standard_columns_to_users_table` (kolumny standardowe w tej
  samej kolejności, `users_history`, pula id); `token` jest tam nullable, bo stockowy model aplikacji go nie nadaje.
  Bez tabeli `users` migracja nic nie robi.
- Tabele strefy z logowaniem (konta, kody logowania, sesje, zaufane urządzenia) tworzy jedna migracja strefy przez
  `Database\ZoneTables`, więc schemat jest identyczny w każdej strefie; strefa paczki to `polygon`
  (`create_polygon_tables`). Konta (`<strefa>_accounts`) mają pełny standard tabel danych.
- **Dwa rodzaje kont:** `<strefa>_accounts` — konta stref (np. `polygon_accounts`:
  model strefy na bazie `Models\ZoneAccount`, np. `Models\PolygonAccount`, guard i provider strefy dopisywane do
  config/auth przez mechanizm stref, [docs/strefy.md](strefy.md), e-mail szyfrowany z `email_hash` = HMAC z `APP_KEY` adresu w postaci kanonicznej (`Auth\EmailIndex`,
  `Contracts\BlindIndex`; konto po adresie: `Queries\Accounts\ZoneAccounts::findByEmail()`), bez hasła — PIN
  przy pierwszym logowaniu, role spatie w guardzie strefy); `users` — konta frontendu (`Models\User`, guard `web`).
  Konto strefy zakłada `php artisan <strefa>:account:create {email} {name} [--role=*] [--organization=<klucz>=<rola>,…]*
  [--default-organization=<klucz>] [--skip-existing]` — organizacje i role w nich jak `accounts[].organizations` w pliku instalacji, np.
  `<strefa>:account:create anna@example.com "Anna Nowak" --organization=<klucz-poradni>=registration`
  (np. `polygon:account:create`; baza `Console\Commands\CreateZoneAccountCommand`, akcja `Auth\CreateZoneAccount`, jedna transakcja z rolami; adres zajęty także przez konto usunięte).
- Nazwa pliku migracji zaczyna się od daty (kolejność) i mówi, czyja jest tabela.
- **Migracje i seedery są rozdzielone:** migracja tworzy i zmienia tylko schemat (tabele, historia, pula id), nigdy nie
  wstawia danych ani nie woła seedera; dane referencyjne dają wyłącznie seedery. Seedery leżą w `src/database/seeders/`
  (`Simplysmart\Polygon\Database\Seeders`, osobne mapowanie PSR-4 w `composer.json`), obok `src/database/migrations/`.
- Seeder główny `DatabaseSeeder` provider rejestruje pod nazwą `DatabaseSeeder`, więc `php artisan db:seed`
  i `migrate --seed` działają bez seedera w projekcie. Najpierw seedery bazowe polygon (`DatabaseSeeder::BASE`):
  słowniki (`LocalizationSeeder`, `polygon:localization:seed`), dane referencyjne organizacji (`OrganizationsSeeder`,
  `polygon:organizations:seed`, §16), pliki instalacji (`InstallSeeder`, `polygon:install`: uprawnienia, role i konta
  startowe stref, [instalacja.md](instalacja.md)); potem seedery paczek z rejestru `Database\PackageSeeders`, w kolejności
  rejestracji providerów. Paczka dodaje swój seeder (z własnego `src/database/seeders/`) w `register()` providera:
  `$this->callAfterResolving(PackageSeeders::class, static fn(PackageSeeders $seeders) => $seeders->add(ShopSeeder::class));`.
  Paczka nie tworzy danych demo. Seedery referencyjne są idempotentne
  (rekord szukany po kodzie z `codeColumn()`, nowy dostaje id z puli seederów, zapis przez model) i wolno je
  uruchomić na produkcji. Nie zawierają sekretów ani danych osobowych.

## 2. Kolumny standardowe (`Database\Columns`)

```php
Schema::create('locale_languages', function (Blueprint $table): void {
    Columns::base($table);                  // początek tabeli
    $table->string('code', 8)->unique();    // kolumny domenowe
    Columns::closing($table, i18n: true);   // koniec tabeli
});
app(History::class)->create('locale_languages');   // locale_languages_history + triggery
app(IdSlots::class)->reserve('locale_languages');   // AUTO_INCREMENT od 1000
```

| Metoda | Kolumny |
| --- | --- |
| `Columns::base()` | `id`, `token` (string 64, unique), `parent_id` (FK do tej samej tabeli, nullable), `name`, `status` (string, nullable), `is_active` (domyślnie `false`), `is_default` (domyślnie `false`), `sort_order` (domyślnie 0) |
| `Columns::closing(bool $i18n = false)` | `json_attributes`, `json_default_settings`, `json_tags`, `json_i18n` (tylko gdy `$i18n`), `json_migrations`, `checksum` (char 64, index), `json_archive`, `created_at`, `updated_at`, `deleted_at` |

- To zwykłe metody statyczne, nie makra `Blueprint`. Nazwy kolumn są stałymi `Database\ColumnNames`.
- **Pule id (`Database\IdSlots`):** id 1–999 to sloty rekordów z seederów (`IdSlots::next()` — kolejny,
  `IdSlots::random()` — losowy wolny, np. konta startowe; pełna pula to błąd);
  rekordy użytkowników dostają id od 1000 (`IdSlots::reserve()`: MySQL `AUTO_INCREMENT`, SQLite `sqlite_sequence`).
- **Tabele łączące** (np. `locale_country_language`) nie mają kolumn standardowych, ale mają historię.
- `status` to `string`, nie MySQL `ENUM`; flagi to `boolean()` w migracji i cast `'boolean'` w modelu.

## 4. Historia zmian (`<tabela>_history`)

Każda tabela danych ma tabelę historii zapisywaną **triggerami bazy** (`AFTER INSERT/UPDATE/DELETE`), więc ślad
zostaje także po zmianach z konsoli SQL.

| Kolumna | Znaczenie |
| --- | --- |
| `row_id` | `id` zmienionego rekordu (bez FK) |
| `action` | `insert`, `update`, `delete` |
| `old_values`, `new_values` | JSON całego wiersza przed i po zmianie |
| `actor_zone`, `actor_id`, `request_id` | kto i w jakim żądaniu; `NULL` = system |
| `created_at` | czas zmiany |

- `app(History::class)->create('tabela')` po `Schema::create()`, `->drop('tabela')` w `down()`; migracja zmieniająca
  kolumny kończy się `->sync('tabela')`. `->trackedColumns('tabela')` zwraca kolumny zapisywane przez trigger.
- Historię ma **każda** tabela danych (także `users`, uprawnienia, tabele łączące i konta strefy); bez historii są tylko
  tabele techniczne: `migrations`, `cache*`, `jobs`, `job_batches`, `failed_jobs`, `sessions`, `password_reset_tokens`
  jednorazowe tabele logowania strefy (`<strefa>_login_challenges`, `<strefa>_sessions`, `<strefa>_trusted_devices`,
  `<strefa>_trusted_peripherals`)
  dziennik zdarzeń konta (`account_events`) i rejestr zgód na cookies (`cookie_consents`), oba tylko dopisywane.
  Test projektu porównuje to z bazą po migracjach.
- Dialekty (`Contracts\HistoryTriggers`): `MysqlHistoryTriggers` (aktor ze zmiennych sesji MySQL `@actor_zone`,
  `@actor_id`, `@request_id`) i `SqliteHistoryTriggers` (aktor `NULL`).
- **Kto zmienił:** trigger nie zna użytkownika aplikacji, więc zmienne sesji ustawia `Database\HistoryActor`:
  middleware `Http\Middleware\RecordHistoryActor` na końcu grupy `web` i w grupie strefy `zone.<strefa>` (po
  `StartSession`) zapisuje strefę (poza strefą guard `web`), zalogowane konto z jawnie nazwanego guarda strefy i losowy identyfikator żądania, a po odpowiedzi je czyści; zadanie
  kolejki działa jako „system” z identyfikatorem zadania (`Listeners\SetHistoryActorForJob`). Konsola i SQL
  zapisują `NULL`. Na SQLite aktor jest zawsze `NULL`.
- **Binlog:** MySQL z włączonym binlogiem odrzuca triggery użytkownika bez `SUPER` (błąd 1419,
  `Database\HistoryTriggersRejected`). Administrator serwera ustawia `log_bin_trust_function_creators = 1`
  (np. `SET PERSIST log_bin_trust_function_creators = ON`), a lokalnie można wyłączyć binlog. Hosting musi też dawać
  uprawnienie `TRIGGER`.

### Dziennik zdarzeń konta

Jeden dziennik dla wszystkich stref i paczek (`Queries\EventLog\AccountEventLog::recent($zone, $account, $limit, $channel)`
→ `list<EventLog\LoggedEvent>`): kanał (`Enums\EventChannel`), typ, opis, chwila, IP, a dla zmian danych — tabela i id
rekordu. Wpisy łączą źródła `Contracts\EventLogSource` z tagu `AccountEventLog::SOURCES_TAG`, od najnowszego.

| Kanał | Źródło | Zapis |
| --- | --- | --- |
| `history` | `EventLog\Sources\HistoryEvents` — **wszystkie** tabele `*_history` bieżącej bazy połączenia (`getCurrentSchemaListing()` — bez innych baz widocznych dla użytkownika MySQL; jedno zapytanie UNION ALL po indeksie `<tabela>_history_actor_index`) | triggery historii: zmiany, których aktorem było konto (`actor_zone`, `actor_id`), oraz utworzenie i zmiany rekordu konta `<strefa>_accounts` robione przez zalogowanego aktora |
| `notification` | `EventLog\Sources\StoredEvents` (`account_events`) | `Http\Middleware\RecordNotificationEvent` w grupie middleware każdej strefy: komunikat statusu (`Http\StatusMessage`) wstawiony w żądaniu — ten sam co toast i dzwonek paska |
| `security` | `StoredEvents` | `EventLog\Listeners\RecordSecurityEvent`: zdarzenia `Auth\Events` (logowanie udane i odrzucone, wylogowanie, blokada, zakończenie sesji, PIN, zapasowy e-mail, zaufane urządzenia) z IP |
| `api` | `StoredEvents` | na przyszłość: `EventLog\EventLog::record($zone, $accountId, EventChannel::Api, $typ, …)` |

- **Automatycznie w każdej paczce:** tabela utworzona przez `History::create()` (z indeksem aktora) trafia do kanału
  historii bez konfiguracji; powiadomienia i bezpieczeństwo działają w każdej strefie z kontami. Paczka dokłada
  własne źródło: klasa `EventLogSource` + `$this->app->tag([Źródło::class], AccountEventLog::SOURCES_TAG)`.
- **Zapis własnych zdarzeń:** `EventLog\EventLog::record()` (tabela `account_events`: `zone`, `account_id`,
  `channel`, `type`, `message` — gotowa treść albo null, `json_context` — wartości opisu, `ip`, `created_at`).
- **Przechowywanie:** wpisy `account_events` starsze niż `polygon.event_log.retention_days`
  (`POLYGON_EVENT_LOG_RETENTION_DAYS`, domyślnie 365; 0 — bez usuwania) usuwa codziennie `polygon:audit:prune`. Tabele
  historii zostają.
- **Teksty** (teksty strefy, potem polygon): `event_log.types.<typ>` (zdarzenia bez treści, z wartościami
  z `json_context`), `event_log.history.<insert|update|delete>` z `:subject` = `event_log.tables.<tabela>` (konto strefy
  — `event_log.tables.zone_accounts`; bez tekstu nazwa tabeli), kanały `enums.event_channel.<kanał>`. Paczka podaje
  nazwy swoich tabel we własnym `lang/<locale>/event_log.php`.
- Czas historii to `CURRENT_TIMESTAMP` bazy — strefa czasu serwera bazy powinna być tą samą co `app.timezone`
  (SQLite w testach zapisuje UTC).

## 5. Modele

```
Illuminate\Database\Eloquent\Model
  └─ Simplysmart\Polygon\Models\MainModel     (abstract: token jako klucz trasy)
       ├─ Simplysmart\Polygon\Models\DataModel  (abstract: tabele z kolumnami standardowymi)
       │    ├─ Models\Dictionaries\{Country, Language, Currency, TaxRate, ExchangeRate, Holiday, MeasureUnit}
       │    └─ Models\{Organization, OrganizationUnitType}
       └─ Simplysmart\Polygon\Models\MainAuthenticatable  (konta stref: to samo co DataModel + Authenticatable)
            └─ Models\PolygonAccount               (polygon_accounts, HasRoles w guardzie `polygon`)
Illuminate\Database\Eloquent\Model
  └─ Models\OrganizationMember                (tabela łącząca organization_members)
Illuminate\Foundation\Auth\User
  └─ Simplysmart\Polygon\Models\User           (tabela users, konta frontendu: te same traity co DataModel + HasRoles)
```

- `Models\User` zastępuje `App\Models\User` (projekt nie ma modeli w `app/`): `config/auth.php` wskazuje go jako
  model providera `users`, a provider paczki ustawia go także wtedy, gdy skonfigurowanej klasy nie ma. Fabryka:
  `Database\Factories\UserFactory` (wymaga fakerphp/faker, czyli zależności deweloperskich).

- `DataModel`: `SoftDeletes`, casty i wartości domyślne kolumn standardowych (`HasStandardColumns`), checksum
  (`HasChecksum`), scope'y `active()`, `default()`, `usable()`, odczyt `defaultSetting('klucz.z.kropkami')`, atrybuty
  `jsonAttribute('klucz')` i `putJsonAttributes([...])` (null usuwa klucz).
- **Model jest czysty:** tabela, typy i relacje; bez logiki biznesowej, zapytań wieloetapowych i `Auth`.
- **Typy:** każda kolumna ma cast; kolumna z wartością domyślną w migracji ma ją też w `$attributes`. Test projektu
  sprawdza casty każdego modelu paczki.
- **Nazwy kolumn:** każda kolumna ma etykietę w `src/lang/<locale>/data.php` paczki, czytaną przez
  `Localization\PackageText::data($model, $kolumna)` (`data.<model>.<kolumna>`, model w snake_case, potem wspólne
  `data.<kolumna>`); test sprawdza kompletność w pl i en. Projekt nadpisuje je w `lang/vendor/polygon/<locale>/data.php`.
- **Relacje tylko w traitach:** `Models/Relations/Has<X>` / `BelongsTo<X>` (`BelongsToCountry`, `BelongsToCurrency`,
  `HasCountries`, `HasOfficialLanguages`, `HasTaxRates`, `SpokenInCountries`, `BelongsToOrganization`,
  `BelongsToParentOrganization`, `BelongsToUnitType`, `BelongsToMember`, `HasOrganizationMembers`, `HasOrganizations`,
  `LocatedInCountry`); model je tylko dołącza.
- **Flagi:** `is_*` — zapisany stan rekordu (boolean); `has_*` — posiadanie cechy, kolumna tylko gdy trzeba po niej
  filtrować; nazwy twierdzące (`is_active`, nie `is_hidden`).
- **`status` i `is_active`:** `status` to standardowy stan wiersza `Enums\RecordStatus` (`draft`, `pending`, `active`,
  `blocked`, `migrating`, `quarantined`, `archived`; nowy wiersz `active`). Zmienia go tylko
  `Database\RecordStatusTransitions` — w transakcji z blokadą wiersza, z kontrolą przejść (`draft → pending → active`,
  `active ↔ blocked`, `active → archived`, dowolny → `migrating` → poprzedni, `quarantined → active`; stan sprzed
  migracji w `json_migrations.record_status.previous`, przywraca go `finishMigration()`), po zatwierdzeniu ze zdarzeniem
  `Events\RecordStatusChanged` (tabela, token, stan przed i po, powód, `Auth\AccountActor`). Model ze stanem
  dziedzinowym nadpisuje `usesRecordStatus()` na `false` i sam podaje cast. `is_active` to wybór administratora
  (widoczność). Wiersz użyteczny = `active` i `is_active` (`usable()`).
- Etykiety enumów (`label()`) to teksty paczki `polygon::enums.*` (`src/lang/<locale>/enums.php`, odczyt
  `Localization\PackageText`); projekt nadpisuje je w `lang/vendor/polygon/<locale>/enums.php`.

## 6. Warstwy

```
Kontroler → Form Request (walidacja) → Action (zapis) / Query (odczyt) → DTO → widok lub Resource
```

- **Queries/** — odczyt danych (`Queries\Dictionaries\*`: filtry, sortowanie, wpisy domyślne).
- **Actions** — zmiany danych w transakcjach z regułami (`Localization\DictionaryManagement`, `Auth\CreateZoneAccount`,
  `Database\RecordStatusTransitions`).
- Scope'y modelu (`active()`, `default()`, `usable()`) to tylko słownik warunków używany przez Queries. Wyszukiwanie
  „zawiera” buduje `Database\LikePattern` (bez znaków `%` i `_` od użytkownika).

## 7. Słowniki i tłumaczenia (i18n)

- Każdy słownik to osobna tabela z prefiksem tematu (`locale_*`), z pełnym standardem kolumn i historią.
- Krótkie tłumaczenia słownika leżą w `json_i18n` (`{"pl": "polski", "en": "Polish"}`, `HasI18n::translatedName()`).
  Brak tłumaczenia w danym języku nie spada na inny język — pokazuje kod (`translationFallback()`).

## 9. Token zamiast `id`

Publiczne adresy używają wyłącznie `token` (losowe 64 znaki, `HasRouteToken`); `id` służy kluczom obcym.

## 10. Checksum rekordu

`checksum` = SHA-256 kanonicznego JSON kolumn domenowych, bez kolumn technicznych (`ColumnNames::CHECKSUM_EXCLUDED`);
liczy go `DataModel` przy zapisie.

## 11. Kolumny `json_*`

| Kolumna | Przeznaczenie |
| --- | --- |
| `json_attributes` | dodatkowe atrybuty bez własnej kolumny; czyta je `jsonAttribute()`, zapisuje `putJsonAttributes()` |
| `json_default_settings` | wartości domyślne dla procesów aplikacji (`defaultSetting()`), nie stałe w kodzie; w kontach stref — ustawienia osoby (np. `organization`, domyślny kontekst: docs/strefy.md) |
| `json_tags` | lista tagów rekordu (wyszukiwanie `JSON_CONTAINS`) |
| `json_i18n` | tłumaczenia krótkich słowników (§7) |
| `json_migrations` | metadane integracji |
| `json_archive` | stare wartości po migracjach danych |

## 13. Lista kontrolna nowej tabeli

1. Migracja w `src/database/migrations/`: `Columns::base()`, kolumny domenowe, `Columns::closing()`.
2. `History::create()` i `IdSlots::reserve()` w tej samej migracji, `History::drop()` w `down()`.
3. Słownik? Prefiks `locale_`, kody ISO w `alpha_code_2`/`alpha_code_3`/`numeric_code` (`Database\CodeColumns`),
   model implementuje `Contracts\DictionaryEntry`, `Columns::closing($table, i18n: true)`.
4. Model dziedziczy `DataModel`, każda kolumna ma cast, wartości domyślne w `$attributes`.
5. Etykiety kolumn w `src/lang/<locale>/data.php` dla każdego języka (pl, en).
6. Enum statusu w `src/app/Enums/` z etykietą w `src/lang/<locale>/enums.php`; relacje jako traity w `src/app/Models/Relations/`.
7. Odczyty w `Queries/`, zmiany w akcjach (transakcja, zapis przez model).
8. Seeder referencyjny w `src/database/seeders/` (idempotentny, id z `IdSlots::next()`) w `DatabaseSeeder::BASE` albo,
   w paczce, w `Database\PackageSeeders` — nigdy wywołany z migracji.
9. Testy: casty, etykiety, triggery historii zgodne z kolumnami.

## 14. Słowniki lokalizacji

| Tabela | Model | Kolumny domenowe |
| --- | --- | --- |
| `locale_currencies` | `Currency` | `alpha_code_3` (ISO 4217), `numeric_code`, `decimals` |
| `locale_languages` | `Language` | `code` (ISO 639-1/2/3), `native_name`, `is_interface`, `flag_icon` |
| `locale_countries` | `Country` | `alpha_code_2`, `alpha_code_3`, `numeric_code`, `dial_code`, `currency_id`, `is_eu`, `flag_icon`, `continent` (`Enums\Continent`), `region_code` (UN M49), `population` |
| `locale_country_language` | `CountryLanguage` (pivot) | `country_id`, `language_id`, `is_primary` |
| `locale_tax_rates` | `TaxRate` | `country_id`, `type` (`Enums\TaxRateType`), `rate`, `valid_from`, `valid_to`, `note` |
| `locale_exchange_rates` | `ExchangeRate` | `currency_id`, `rate_date`, `rate` (PLN za 1 jednostkę), `source` (`Enums\ExchangeRateSource`), `table_number` |
| `locale_holidays` | `Holiday` | `country_id`, `holiday_date`, `source` (`Enums\HolidaySource`), `is_day_off` |
| `locale_measure_units` | `MeasureUnit` | `country_id`, `code` (symbol), `unece_code` (UN/ECE Rec. 20), `kind` (`Enums\MeasureUnitKind`) |

- `name` jest w języku aplikacji (`app.locale`), `json_i18n` ma nazwy w językach interfejsu (`APP_LOCALES`,
  `polygon.locale.enabled`; `Localization\DictionaryLocales`).
- `is_default` — kraj, język i waluta aplikacji (po jednym, przy pierwszym seedowaniu z `APP_COUNTRY`,
  `APP_LOCALE`, `APP_CURRENCY`; domyślnie Polska, polski, złoty). Nowa instalacja włącza walutę aplikacji z `LocalizationData::ACTIVE_CURRENCIES`
  i tylko języki interfejsu.
- Dane krajów, języków i walut pochodzą z ICU (rozszerzenie `intl`); stawki VAT wszystkich państw UE (dane na 2025 r.;
  Polska w całości z „zw”, pozostałe do weryfikacji w TEDB; stawki krajów spoza UE dodaje administrator); jednostki miar Polski, Wielkiej Brytanii i USA dopisuje
  `MeasureUnitsSeeder` (w `LocalizationSeeder`).
- **Odczyty** (`Queries\Dictionaries`): `DefaultEntries` (wpis `is_default`, a bez niego wpis o kodzie z configu:
  `APP_COUNTRY`, `APP_LOCALE`, `APP_CURRENCY`), `DictionaryList` (pełne słowniki, także wyłączone wpisy, i stawki VAT
  kraju), `DictionarySearch` (języki, kraje, waluty po nazwie i kodzie; kraje po nazwie święta), `TaxRatesInForce`
  (stawki kraju w danym dniu, podstawowa, stawka aplikacji — bez słownika `APP_DEFAULT_VAT`), `ExchangeRatesOn` (kurs
  z dnia, z ostatniego dnia publikacji przed datą — reguła przeliczeń faktur, przeliczenie przez PLN w bcmath),
  `HolidaysIn` (dni wolne w okresie, dzień roboczy), `MeasureUnits` (jednostki kraju).
- **Zmiany** (`Localization\DictionaryManagement`): włączanie i wyłączanie krajów, języków i walut (bez wpisów
  domyślnych i języków interfejsu), nowa stawka VAT od daty (nowa podstawowa kończy poprzednią dzień wcześniej)
  i zakończenie stawki; odmowa to `DictionaryChangeRejected`. Słowniki zarządzane przez administratora:
  `Localization\Dictionary`.
- **Języki interfejsu** (`Contracts\InterfaceLocales`, `Localization\DictionaryInterfaceLocales`): wybrane w słowniku
  (`is_interface`, domyślny `is_default`), zawsze w granicach configu (`APP_LOCALE` + `APP_LOCALES`); bez słownika
  obowiązuje config; wynik w cache, `forget()` po zmianie słownika.
- Dni wolne: `HolidaysSeeder` (w `LocalizationSeeder`) dopisuje ogólnokrajowe święta Polski na lata 2026–2027
  (dane z Nager.Date, `source` = `nager`; nazwa polska, `json_i18n` z angielską) tylko brakującym dniom — dnia wolnego
  wpisanego ręcznie nie nadpisuje. Kolejne lata dopisuje się w `HolidaysSeeder::HOLIDAYS`.
- Kursy walut: `ExchangeRatesSeeder` (w `LocalizationSeeder`) dopisuje kursy tabeli A NBP walut CHF, EUR, GBP i USD
  z dni publikacji 2026-10-29 – 2026-11-05 (`source` = `nbp`, numer tabeli) tylko brakującym parom waluta + dzień —
  kursu wpisanego ręcznie nie nadpisuje. Kolejne dni dopisuje się w `ExchangeRatesSeeder::RATES`.
- **Synchronizacja** (`Providers\DictionarySyncServiceProvider`): kursy z tabeli A NBP (`ExchangeRates\ExchangeRateSync`,
  dostawca `Contracts\ExchangeRateProvider` — domyślnie `ExchangeRates\NbpTableA`, okres dzielony po 93 dni) dla
  aktywnych walut bez PLN, komenda `polygon:exchange-rates:sync [--from= --to=]` (domyślnie `EXCHANGE_RATES_DAYS_BACK`
  dni wstecz, harmonogram w dni robocze o `EXCHANGE_RATES_SCHEDULE_AT`, domyślnie 12:30; pusta — bez harmonogramu);
  święta z Nager.Date (`Holidays\HolidaySync`, dostawca `Contracts\HolidayProvider` — domyślnie `Holidays\NagerDate`,
  tylko ogólnokrajowe dni wolne typu „Public”, dwa święta jednego dnia we wspólnym wpisie) dla aktywnych krajów,
  komenda `polygon:holidays:sync [--year=* --country=*]` (domyślnie bieżący i następny rok, harmonogram raz w miesiącu,
  `HOLIDAYS_SCHEDULE`). Obie idempotentne i bez nadpisywania wpisów ręcznych; adresy i limity czasu: `NBP_API_URL`,
  `NBP_API_TIMEOUT`, `HOLIDAYS_API_URL`, `HOLIDAYS_API_TIMEOUT`. Brak odpowiedzi to `ExchangeRatesUnavailable`
  / `HolidaysUnavailable`.
- **Wpisy ręczne**: `ExchangeRates\ManualExchangeRates` (kurs dodatni z dnia bez kursu; usunąć można tylko kurs ręczny)
  i `Holidays\ManualHolidays` (dzień wolny z nazwą na dzień bez wpisu; usunąć można tylko wpis ręczny); odmowa to
  `ExchangeRatesRejected` / `HolidaysRejected`.
- **Prośby o aktualizację słowników** (`dictionary_update_requests`, `Models\DictionaryUpdateRequest`, stan
  `Enums\DictionaryUpdateStatus`): strefa nie pobiera danych z zewnątrz sama — konto strefy prosi
  (`DictionaryUpdates\DictionaryUpdateRequests::request()`, jedna otwarta prośba na słownik), administrator zatwierdza
  (zadanie `RunDictionaryUpdate` w kolejce, jedna próba) albo odrzuca, a wynik albo błąd trafia do prośby. Słownik
  paczki to `Contracts\DictionaryUpdater` zarejestrowany w `DictionaryUpdates\DictionaryUpdaters` (singleton) w providerze
  paczki; odczyty: `Queries\DictionaryUpdates\DictionaryUpdateRequestList`.
- Dane startowe: `php artisan polygon:localization:seed`. Ponowne uruchomienie dopisuje tylko brakujące wpisy, a wybory
  administratora (włączenie, domyślny, usunięte stawki) zostają.

## 15. Uprawnienia (spatie/laravel-permission, zespół = organizacja)

| Tabela | Kolumny |
| --- | --- |
| `permissions` | kolumny standardowe + `guard_name`; unikalne `name` + `guard_name` |
| `roles` | kolumny standardowe + `guard_name` + `organization_id` (zawsze null — role są wspólne dla organizacji); unikalne `name` + `guard_name` |
| `model_has_permissions`, `model_has_roles` | `id`, `permission_id` / `role_id`, `model_type`, `model_id`, `organization_id` (null — przypisanie globalne); unikalne przypisanie w organizacji |
| `role_has_permissions` | `id`, `permission_id`, `role_id`; unikalna para |

- Nazwy tabel i kolumn: `Permissions\PermissionTables` (kolumna zespołu `TEAM_FOREIGN_KEY` = `organization_id`).
  Konfigurację spatie ustawia `Permissions\PermissionDefaults` (po rejestracji providerów): modele
  `Models\Permissions\{Role,Permission}`, `teams = true`, model zespołu `Models\Organization`; nie publikuj
  `config/permission.php`. Kolumnę zespołu dodaje migracja `add_organization_to_permission_tables` (przypisania sprzed
  niej zostają globalne).
- **Role w organizacji:** konto może mieć w każdej organizacji inne role (np. właściciel w jednej, lekarz w drugiej).
  Nadaje i czyta je `Permissions\OrganizationRoles` (`assign()`, `names()`; organizacja null — role globalne;
  `assignIn()` dla zapisanej organizacji — bez całkowitego id rzuca `LogicException` zamiast nadać role globalne;
  `within()` uruchamia działanie w zespole organizacji i przywraca poprzedni; `holders()` — aktywne konta modelu strefy
  z rolą w organizacji, np. lekarze poradni), niezależnie od zespołu żądania. Role globalne mają hero i konta bez organizacji (`Auth\CreateZoneAccount`,
  `<strefa>:account:create`); role personelu nadaje instalator w organizacjach z pliku ([instalacja.md](instalacja.md)).
- **Zespół żądania:** `Http\Middleware\UseOrganizationPermissions` w grupie middleware strefy ustawia zespół spatie
  (przez `OrganizationRoles::within()`) na bieżącą organizację konta (`Contracts\CurrentOrganization`); hero i konto bez organizacji — null (role globalne).
  `hasRole()`, `can()`, `checkPermissionTo()` i `zone.permission:*` liczą więc role w bieżącej organizacji. Poza
  żądaniem strefy (konsola, kolejka) zespół to null.
  W strefie z kontekstem roli (`role_contexts`) liczy się tylko aktywna rola konta w bieżącej organizacji
  (`Permissions\ActiveRole`, docs/strefy.md → „Kontekst roli”); `OrganizationRoles::broadest()` daje domyślną —
  rolę z największą liczbą uprawnień.
- Role i uprawnienia mają pełny standard tabel danych (traity `HasRouteToken`, `HasStandardColumns`, `HasChecksum`,
  soft delete), historię i pulę id; tabele łączące mają `id` zamiast złożonego klucza spatie (dla historii).
- Model z rolami dołącza `Spatie\Permission\Traits\HasRoles`; model inny niż provider guarda podaje `$guard_name`.

## 16. Organizacje

Organizacja to firma korzystająca z aplikacji, wspólna dla stref. Schemat powstaje w jednej migracji
(bez osobnych migracji `add_*`); role konta zależą od organizacji (zespoły spatie, §15), a bieżącą
organizację wybiera kontekst organizacji konta w strefie ([strefy.md](strefy.md), „Kontekst organizacji”); widoki, formularze
i zarządzanie organizacjami dodaje paczka strefy.

| Tabela | Model | Standard | Kolumny domenowe |
| --- | --- | --- | --- |
| `organizations` | `Models\Organization` | pełny, drzewo przez `parent_id` | `is_department`, `is_cooperation` (§20), `unit_type_id`, `short_name`, `color`, dane firmy (`Organization::DETAIL_LENGTHS`) |
| `organization_unit_types` | `Models\OrganizationUnitType` | pełny | `code` (unikalny), `number_prefix`, `icon`, `is_internal`, `is_public`; `json_attributes.fields` — pola podorganizacji typu |
| `organization_members` | `Models\OrganizationMember` | łącząca, z historią | `organization_id`, `model_type`, `model_id`, `timestamps`; unikalne organizacja + konto |

- **Dane firmy** (opcjonalne): `nip` (nieunikalny — oddział może mieć NIP firmy, indeks), `regon`, `krs`, `phone`
  i `mobile_phone` (z prefiksem kraju, `Organization::PHONES`), `email`, `billing_email`, `street`, `postal_code`,
  `city` (`Organization::address()`) i `country_code` (kod alpha-2 słownika krajów, relacja `country()` —
  `Relations\LocatedInCountry`). Nazwa skrócona (`short_name`, do `Organization::SHORT_NAME_MAX_LENGTH` = 100 znaków):
  `shortName()` daje ją, a bez niej pełną nazwę. Kolor (`color`, `#rrggbb`): `color()` bez zapisanego koloru zwraca
  stały kolor z `Organization::COLOR_PALETTE` według id. Ikona z `Organization::ICONS` w `json_attributes.icon` (`icon()`).
- **Departament** (`is_department`, `isDepartment()`): wewnętrzna agregacja — dział jednostki (organizacji bez flagi)
  z własnymi członkami, bez własnych danych; nazwa „Jednostka · Departament” z `contextName()`. Reguły drzewa
  (departament bezpośrednio pod jednostką, bez organizacji pod sobą) egzekwuje paczka zarządzająca organizacjami.
- **Typy jednostek:** słownik z typami domyślnymi (siedziba, placówka, filia, poradnia, oddział, departament, pracownia, zakład,
  rejestracja, jednostka ogólna, dział administracyjny, dział wewnętrzny) w slotach 1–999 z polami podorganizacji
  (`OrganizationUnitType::fields()`), z `Database\Seeders\OrganizationUnitTypeSeeder` (w `OrganizationsSeeder`);
  `displayNumber()` dokleja `number_prefix`. Usunięcie typu zostawia jednostkę bez typu (`nullOnDelete`).
- **Organizacja hero** (`Organization::HERO_ID` = 1, nazwa `Organization::HERO_NAME` = „Simplysmart”, `is_default`;
  `isHero()`): organizacja operatora aplikacji, zakładana automatycznie przez seeder główny (`HeroOrganizationSeeder` w
  `OrganizationsSeeder`, przed plikami instalacji — przywraca usuniętą i wyłączoną, zmienionej nazwy nie nadpisuje).
  Konto, któremu nadano rolę `hero` (`Auth\CreateZoneAccount`, instalator), zostaje jej członkiem, o ile już istnieje (`Organizations\OrganizationMembership::joinHeroOrganization()`),
  a członek organizacji hero pracuje jak hero: w kontekście każdej aktywnej organizacji ([strefy.md](strefy.md),
  „Kontekst organizacji”). Frontend stref jej nie pokazuje — scope `Organization::query()->visible()` (bez niej)
  i `Contracts\CurrentOrganization::contexts()`/`visible()`. Seedery typów i organizacji hero uruchamia
  `OrganizationsSeeder` (`php artisan polygon:organizations:seed`, także w `DatabaseSeeder`).
- **Członkostwo** konta strefy w organizacji jest niezależne od ról: `ZoneAccount::organizations()`
  (`Relations\HasOrganizations`, morph `model`), `Organization::members()`; dodaje i usuwa je
  `Organizations\OrganizationMembership` (`add()`, `remove()`), a aktywne (organizacja włączona i nieusunięta) czyta
  `Queries\Organizations\ActiveMemberships`; aktywną organizację po tokenie z formularza —
  `Queries\Organizations\ActiveOrganizations::findByToken()`. Usunięcie organizacji (fizyczne) kasuje członkostwa (`cascadeOnDelete`),
  zwykle organizację usuwa się miękko.
- Rekord należący do organizacji ma kolumnę `Organization::FOREIGN_KEY` (`organization_id`) i relację
  `Relations\BelongsToOrganization`.

## 17. Zasoby organizacji

Zasób to coś, co organizacja ma i czego używa w pracy: gabinet (pomieszczenie przyjęć), sprzęt albo inny zasób. Właścicielem
jest jedna organizacja; korzystają z niego ona i jej jednostki podrzędne (np. gabinet siedziby w grafiku poradni).
Rezerwacje i grafiki zasobów dodają paczki stref, odwołując się do zasobu kluczem `resource_id`
(`OrganizationResource::FOREIGN_KEY`).

| Tabela | Model | Standard | Kolumny domenowe |
| --- | --- | --- | --- |
| `organization_resources` | `Models\OrganizationResource` | pełny, z historią i pulą id | `organization_id` (właściciel, usunięcie organizacji z zasobami zablokowane), `kind` (`Enums\ResourceKind`: `room`, `equipment`, `other`), `code` (krótki kod, np. „G3”, unikalny w organizacji) |

- Relacja `Organization::resources()` — zasoby, których organizacja jest właścicielem.
- **Odczyt** (`Queries\Organizations\OrganizationResources`): `available()` — aktywne zasoby organizacji i jej przodków
  (opcjonalnie jednego rodzaju), `findByToken()` i `includes()` w tym samym zakresie (formularz jednostki nie wskaże
  zasobu sąsiedniej jednostki), `lineage()` — id organizacji i jej przodków.
- `label()` — „kod · nazwa” do list i grafiku. Nowy zasób to aktywny gabinet (`kind` = `room`).
- Zasoby startowe: pliki instalacji, `organizations.<klucz>.resources` ([instalacja.md](instalacja.md)).

## 18. Kalendarz zasobów

Kalendarz to dostępność zasobu organizacji (grafik) i interakcje na nim (rezerwacje): w przychodni wizyty u lekarza
w gabinecie, w innej branży np. rezerwacje sal. Polygon zna zasób, jednostkę, wykonawcę (konto dowolnej strefy, np.
lekarz) i przedział czasu; znaczenie rezerwacji (np. dane pacjenta) trzyma paczka strefy we własnej tabeli
z kluczem `booking_id` (`ResourceBooking::FOREIGN_KEY`), a reguły wykonawcy (np. rola lekarza w jednostce) sprawdza ona
przed zapisem grafiku.

| Tabela | Model | Kolumny domenowe |
| --- | --- | --- |
| `resource_schedules` | `Models\ResourceSchedule` | `organization_id` (jednostka), `resource_id`, `performer_type`/`performer_id` (morph, opcjonalny), `weekday` (ISO 1–7), `starts_at`, `ends_at` (time), `slot_minutes` (null — bez slotów), `week_interval` (co ile tygodni od tygodnia `valid_from`, 1 — co tydzień), `fills_gaps` (wypełnia wolny czas zasobu, bez wyłączności), `valid_from`, `valid_to` (null — bez końca) |
| `resource_schedule_days` | `Models\ResourceScheduleDay` | `schedule_id` (blok grafiku, usuwany z nim), `day`, `slot_minutes` — długość slotu bloku tylko w tym dniu (jeden wpis na blok i dzień) |
| `resource_bookings` | `Models\ResourceBooking` | `organization_id`, `resource_id`, wykonawca (morph), `kind` (rodzaj z paczki strefy, np. `<strefa>.visit`), `starts_at`, `ends_at`, `status` (`Enums\BookingStatus`: booked, confirmed, completed, cancelled, no_show — stan dziedzinowy zamiast RecordStatus), `booked_by` i `confirmed_by` (morph konta), `confirmed_at` (czas potwierdzenia) |

- **Grafik** (`Calendar\SaveSchedule`, `ScheduleInput`, `ScheduleConflicts`): w transakcji z blokadą wiersza zasobu
  i wykonawcy odrzuca (`ScheduleRejected`, `ScheduleConflict`) przedział bez slotu albo z okresem ważności kończącym
  się przed początkiem, zasób spoza jednostki i jej przodków oraz nakładanie się na inny grafik tego zasobu albo tego
  wykonawcy w tym dniu tygodnia i pokrywającym się okresie ważności — z cyklem tygodni (`Calendar\WeekCycle`) tylko
  wtedy, gdy cykle mają wspólne tygodnie (dwa grafiki co 2 tygodnie na zmianę nie kolidują). Grafiku z przyszłymi
  rezerwacjami nie można usunąć.
- **Wolne terminy** (`Calendar\FreeSlots`, `Slot`): sloty grafiku wykonawcy w jednostce w danym dniu (dziś — cały grafik, także
  sloty, których godzina już minęła; dni wcześniejsze — brak), bez zajętych przez rezerwacje wykonawcy albo zasobu (w dowolnej jednostce), dni wolnych kraju aplikacji (`HolidaysIn`)
  i — na zasobie wynajętym — dni, w których umowa najmu nie obowiązuje (§20);
  `days()` — najbliższe dni z wolnymi terminami.
- **Rezerwacja** (`Calendar\BookSlot`): blokuje (`FOR UPDATE`) wiersz zasobu, potem wykonawcy i dopiero wtedy sprawdza
  slot — równoległa rezerwacja tego terminu czeka na blokadę i kończy się `SlotUnavailable`. Wywołana w transakcji
  paczki strefy staje się jej częścią (rezerwacja i dane dziedzinowe razem albo wcale).
- **Rezerwacja nadliczbowa** (`BookSlot::bookOverflow()`): ponad wolne sloty, na końcu bloku grafiku ze slotami
  kończącego się o podanej godzinie (`FreeSlots::scheduleEndingAt()` — dzień, ważność, cykl i najem jak przy wolnych
  terminach; blok nie może być z dnia minionego). Każda dostaje własną godzinę w kolejce bloku: pierwsze wolne miejsce
  co `slot_minutes` od końca ostatniego pełnego slotu (`ResourceSchedule::overflowStartsAt()`; `FreeSlots::nextOverflow()` /
  `ResourceSchedule::nextOverflowAt()` — miejsce odwołanej wraca do kolejki), na jeden slot
  (`ResourceBooking::placeOverflow()`); miejsce liczone pod blokadami, więc równoległe zapisy nie dostaną tej samej
  godziny. Gdy długość bloku nie dzieli się przez `slot_minutes` (8:00–10:00 po 25 min — sloty do 9:40), reszta czasu
  (`leftoverMinutes()`) przypada pierwszej nadliczbowej (9:40, `startsInLeftover()`), kolejne co slot (10:05…);
  `bookOverflow(..., leftoverOnly: true)` zapisuje tylko to miejsce (sprawdzane pod blokadami). `json_attributes.overflow` (`ResourceBooking::OVERFLOW`, `isOverflow()`) ją
  odróżnia, a `json_attributes.overflow_after` (`OVERFLOW_AFTER` — koniec bloku „HH:MM”) wiąże z blokiem
  (`ResourceSchedule::holds()`, także przy usuwaniu grafiku z przyszłymi rezerwacjami). Slotów nie zajmuje (`FreeSlots` ją
  pomija), więc nie blokuje następnego bloku. Rezerwacje sprzed kolejki (bez `overflow_after`, wszystkie o końcu bloku)
  dostają kolejne godziny jednorazowo: `php artisan polygon:calendar:overflow-repair` (`Calendar\OverflowQueueRepair`, od
  dziś; ponownie niczego nie zmienia). Czy wykonawca przyjmuje nadliczbowo — decyduje paczka strefy. Blokady jak przy `book()`.
  **Długość slotu w dniu** (`Calendar\QueueRetiming`, `resource_schedule_days`): przeliczenie kolejki wykonawcy
  w jednostce w jednym dniu (nie minionym) — każdy jego blok ze slotami (`FreeSlots::blocksOn()`) dostaje inną długość
  slotu tylko w tym dniu (`ResourceSchedule::slotMinutesOn()`, wiele bloków i dni jednym zapytaniem — `preloadDays()`;
  wartość równa grafikowi usuwa wpis), a jego rezerwacje — nowe godziny według miejsca w kolejce (numer slotu po
  dotychczasowej długości): miejsce n → początek bloku + n × nowa długość. Miejsca poza pełnymi slotami stają się
  nadliczbowe, nadliczbowe mieszczące się w bloku — zwykłymi (`ResourceBooking::placeInSlot()`); rezerwacje od ręki
  i wskazane przez paczkę strefy (np. rozpoczęta wizyta) zostają na swojej godzinie. Wolne terminy, kolejka nadliczbowych
  i dostępność zasobu po bloku liczą się z długością dnia. Odrzuca slot krótszy niż `ScheduleConflicts::MIN_SLOT_MINUTES`
  albo dłuższy niż blok (`ScheduleRejected`). `retimeBlock()` — jeden blok w dniu; `retimeFuture()` — stała zmiana
  długości w grafiku: przed zapisem grafiku przelicza kolejki bloku we wszystkich przyszłych dniach z rezerwacjami (dni
  z własną długością bez zmian; z `$from` — od tego dnia, a dni od dziś do dnia przed nim dostają wpis z dotychczasową
  długością), a `forgetMatchingDays()` po zapisie usuwa zbędne wpisy dni.
  **Dostępność zasobu po bloku** (`FreeSlots::roomTakenAfter()`): pierwsza kolizja w oknie slotu kolejnej rezerwacji
  nadliczbowej (`nextOverflow()`)
  (`Calendar\RoomTaken` — od kiedy, powód `Enums\RoomTakenBy`, wykonawca i jednostka): inny grafik zasobu (bez
  wypełniających), okno najmu na wyłączność innej jednostki, rezerwacja zajmująca termin innego wykonawcy (koniec
  własnego najmu kooperacji po bloku kolizją nie jest); null — zasób dostępny. Czy kolizja wyłącza zapis nadliczbowy — decyduje paczka strefy.
- **Rezerwacja od ręki** (`BookSlot::bookInstant()`): na podaną godzinę, długość (minuty) i zasób, bez sprawdzania
  siatki slotów grafiku — np. wykonawca zapisujący pacjenta, który jest u niego teraz. `json_attributes.instant`
  (`ResourceBooking::INSTANT`, `isInstant()`) ją odróżnia; zajmuje swój czas jak zwykła rezerwacja (`FreeSlots` omija
  sloty, które pokrywa). Blokady jak przy `book()`. Czy wykonawca może tak zapisać i na którym zasobie — decyduje paczka
  strefy.
- **Stan** (`Calendar\BookingStatusChange`): zapisana → potwierdzona, wykonana, odwołana, nieobecność; potwierdzona →
  wykonana, odwołana, nieobecność; wykonana, odwołana i nieobecność są końcowe; odwołana zwalnia termin. **Lista dnia**: `Calendar\DayBookings` (jednostki, dzień, opcjonalnie rodzaj).
- **Jednostki** (`Queries\Organizations\OrganizationUnits`): organizacja i jej aktywne jednostki podrzędne bez hero —
  zakres pracy konta w strefie.
- Grafik startowy: pliki instalacji, `organizations.<klucz>.schedule` ([instalacja.md](instalacja.md)).

## 19. Kontrahenci

Kontrahent to firma, z którą organizacja pracuje (np. pracodawca kierujący pracowników na badania). Należy do jednej
organizacji i jest dostępny także w jej jednostkach podrzędnych. Paczki stref odwołują się do niego kluczem
`contractor_id` (`Contractor::FOREIGN_KEY`), np. stanowiska i zatrudnienia pracowników.

| Tabela | Model | Kolumny domenowe |
| --- | --- | --- |
| `contractors` | `Models\Contractor` | `organization_id`, `short_name`, `nip` (10 cyfr, unikalny w organizacji), `regon`, `krs`, `street`, `postal_code`, `city`, `country_code`, `email`, `phone`, `notes`; dane do faktury: `billing_name`, `billing_nip`, `billing_street`, `billing_postal_code`, `billing_city`, `billing_country_code`, `billing_contact_name`, `billing_email` |
| `contractor_contacts` | `Models\ContractorContact` | `contractor_id`, `name` (imię i nazwisko), `role`, `phone`, `email`, `is_primary` |
| `contractor_contracts` | `Models\ContractorContract` | `contractor_id`, `name` (numer), `signed_on`, `valid_from`, `valid_to`, `notes`; `status()` — `Enums\ContractStatus` (przyszła, obowiązuje, wygasła) |

- **Zapis** (`Contractors\SaveContractor`, `ContractorData`): NIP i REGON normalizowane do cyfr i sprawdzane, NIP
  unikalny w organizacji (także wśród usuniętych); odmowa — `Contractors\ContractorRejected` z polem formularza
  (`Validation\FieldRejected`: `toValidationException()` daje błąd przy tym polu).
  `SaveContact` — jeden kontakt główny na kontrahenta; `SaveContract` — umowa nie kończy się przed początkiem.
  `SaveBillingData` (`BillingData`) — dane do faktury (pełna nazwa nabywcy, NIP, adres, osoba kontaktowa, e-mail do
  wysyłki faktur) osobno od danych firmy: NIP sprawdzany (pole `billing_nip`), ale nie unikalny; `hasBillingData()`.
- **Odczyt** (`Queries\Contractors\ContractorSearch`): kontrahenci organizacji i jej przodków po nazwie, wyszukiwanie po
  początku NIP-u (co najmniej 3 cyfry) albo fragmencie nazwy; własna kolejność wyniku — domknięcie `$order` w `in()`
  (np. sortowanie po kolumnach listy w paczce strefy); `findByToken()`, `includes()` w tym samym zakresie.
- **Identyfikatory** (`Identifiers\Nip`, `Regon`, `Pesel` — z datą urodzenia i płcią) i reguły walidacji
  `Rules\Nip`, `Rules\Regon`, `Rules\Pesel` (komunikaty `identifiers.*`).

## 20. Najem zasobów i kooperacja

Właściciel zasobu (np. gabinetu) wynajmuje go innej organizacji-klientowi na okres i w oknach godzinowych. Najemca
prowadzi na nim własny grafik i rezerwacje w **podorganizacji kooperacji** (`organizations.is_cooperation`, `parent_id`
= organizacja najemcy); właściciel widzi i zapisuje w kalendarzu najemcy tylko przez nią, w zakresie poziomów
udostępnienia umowy.

| Tabela | Model | Kolumny domenowe |
| --- | --- | --- |
| `resource_leases` | `Models\ResourceLease` | `organization_id` (właściciel zasobu), `resource_id`, `lessee_organization_id`, `cooperation_organization_id`, `contractor_contract_id` (opcjonalna umowa kontrahenta właściciela, §19), `name` (numer umowy), `signed_on` (data zawarcia — tylko informacja, bez wpływu na grafik), `valid_from` (rozpoczęcie cyklu i okresu umowy), `valid_to` (null — bezterminowo), `windows` (JSON `[dzień ISO, "HH:MM", "HH:MM"]`, bez okien — cały zasób), `week_interval` (okna co ile tygodni od tygodnia `valid_from`), `mode` (`Enums\LeaseMode`: `windows` — na wyłączność, `on_demand` — na żądanie), `access` (JSON, `Enums\LeaseAccess`), `wallboard_token` (losowy token publicznej tablicy) |

- **Okna** (`Leases\LeaseWindows`): kilka okien w jednym dniu (np. 08:00–12:00 i 18:00–22:00); `covers()` — blok mieści
  się w jednym oknie, `overlaps()`, `isValid()` (bez nakładania się w dniu), `label()`.
- **Udostępnienie** (`Enums\LeaseAccess`): `book` — właściciel zapisuje wizyty w kooperacji (daje też podgląd),
  `view` — grafik i zapisy tylko do odczytu, `wallboard` — publiczna tablica online (`grants()`).
- **Zapis** (`Leases\SaveLease`, `LeaseInput`, `LeaseConflicts`): w transakcji z blokadą wiersza zasobu (jak grafik)
  odrzuca (`LeaseRejected`, `LeaseConflict`) brak numeru, błędne okna albo okres, zasób spoza organizacji właściciela
  i jej przodków, najemcę w drzewie właściciela, kooperację bez flagi, nieaktywną albo nie najemcy, umowę kontrahenta
  spoza właściciela, nakładanie się okien z innym najmem zasobu w pokrywającym się okresie, grafik innej jednostki
  w oknach, a przy zmianie umowy — grafik kooperacji poza nowymi oknami albo okresem. `terminate()` — umowa obowiązuje
  do podanego dnia, grafik kooperacji na zasobie kończy się tego dnia, a zwrócone zapisy po nim są do odwołania;
  `renewWallboardToken()` unieważnia stary link tablicy.
- **Grafik** (§18): właściciel nie układa grafiku w wynajętych oknach (`ScheduleConflict::LeasedOut`), kooperacja tylko
  w oknach i okresie swojej umowy (`OutsideLease`; umowa z końcem wymaga grafiku z końcem). Lekarz może mieć w dniu
  kilka bloków z przerwą — każdy blok to osobny wiersz grafiku. `OrganizationResources` daje kooperacji zasoby
  wynajęte jej w umowach obowiązujących dziś albo później; `owns()` — zasób własny (nie wynajęty).
- **Odczyt** (`Queries\Leases\ResourceLeases`): `ofOwner()`, `findOfOwner()`, `overlapping()`, `ofCooperation()`,
  `channels(owner, access)` — najmy zasobów właściciela (z przodkami) obowiązujące dziś albo później, dające poziom
  udostępnienia; `byWallboardToken()` — obowiązująca dziś umowa z poziomem `wallboard`.
- **Najem na żądanie** (`LeaseMode::OnDemand`): okna wyznaczają godziny, w których najemca może korzystać z zasobu, bez
  wyłączności — nie blokują grafiku właściciela ani innych najmów. Grafik kooperacji musi wypełniać wolny czas
  (`fills_gaps`): nie zajmuje zasobu, a `FreeSlots` daje terminy tylko poza innym grafikiem zasobu, oknami najmów na
  wyłączność innych jednostek i rezerwacjami. `ResourceLeases::bookingCounts()` liczy wizyty umowy w okresie (po stanie)
  do rozliczenia.
- **Tablica** (`Leases\Wallboard`, `WallboardEntry`): godziny przyjęć kooperacji na zasobie w dniu (blok grafiku
  w oknach umowy, wykonawca, zasób, liczba zajętych terminów) — bez danych osób zapisanych.
- Umowy startowe: pliki instalacji, `organizations.<właściciel>.leases` i `is_cooperation` ([instalacja.md](instalacja.md)).

## 21. Faktury i integracja z Fakturownią

Organizacja główna klienta (najwyższa nad daną organizacją, bez hero — `Invoicing\InvoicingAccounts::root()`) wystawia
faktury swoim kontrahentom i ma jedno konto Fakturowni; jednostki podrzędne korzystają z niego. Faktura (VAT albo
pro forma) powstaje w aplikacji, a wysyła ją kolejka — numer nadaje Fakturownia; faktury VAT i pro formy wystawione
w Fakturowni są pobierane do kart kontrahentów (tylko do odczytu).

| Tabela | Model | Kolumny domenowe |
| --- | --- | --- |
| `invoicing_accounts` | `Models\InvoicingAccount` | `organization_id` (unikalne — organizacja główna), `provider` (`Enums\InvoicingProvider`), `subdomain`, `api_token` (cast `encrypted`, `$hidden`), `department_id`, `contractors_synced_at`, `invoices_synced_at`, `auto_sync` (nocna synchronizacja), `last_sync_report` (json — `Invoicing\InvoicingSyncReport`), `last_error` |
| `invoicing_contractor_links` | `Models\InvoicingContractorLink` | `invoicing_account_id`, `contractor_id`, `external_id` (id klienta w Fakturowni), `external_updated_at`, `synced_at`, `synced_checksum`; unikalne (konto, `external_id`) i (konto, `contractor_id`) |
| `invoices` | `Models\Invoice` | `organization_id` (wystawca), `contractor_id`, `name` (numer: roboczy, po wysyłce nadany), `status` (`Enums\InvoiceStatus` — stan dziedzinowy), `kind` (`Enums\InvoiceKind`), `source` (`Enums\InvoiceSource`: wystawiona w aplikacji albo pobrana z Fakturowni), `issue_date`, `sell_date`, `payment_due`, `payment_method` (`Enums\PaymentMethod`), `currency_code`, `total_net`/`total_vat`/`total_gross`, migawka `seller_*` i `buyer_*`, `external_id`, `external_token`, `external_number`, `external_url`, `external_status` (stan w Fakturowni: issued, sent, paid…), `external_updated_at`, `paid_at`, `sent_at`, `error`, `notes`; unikalne (`organization_id`, `external_id`) |
| `invoice_items` | `Models\InvoiceItem` | `invoice_id`, `name`, `quantity`, `unit`, `unit_price_net`, `tax` (`Enums\InvoiceTax`: stawka, „zw”, „np”), `tax_percent` (migawka), `tax_rate_id` (stawka słownika), `net`, `vat`, `gross` |

- **Klient API** (`Integrations\Fakturownia\FakturowniaClient`, fabryka `FakturowniaClients` — subdomena tylko
  `[a-z0-9-]`): odczyty ponawiane przy 429, 5xx i braku połączenia, zapisy tylko przy 429; odmowa to `FakturowniaFailed`
  (kod HTTP, `unauthorized()`, `retryable()`) z tokenem usuniętym z komunikatu. Tłumaczenia: `ClientMapper`
  (kontrahent ⇄ klient, `external_id` klienta = token kontrahenta), `InvoiceMapper`, stawki VAT — tylko `TaxRateCode`
  (procent → liczba, zwolnienie → `zw`, nie podlega → `np`).
- **Identyfikatory faktury**: nasz `token` idzie jako `oid` z `oid_unique` — klucz idempotencji; `id` Fakturowni →
  `external_id` (API, PDF), jej `token` → `external_token` (publiczny link). Wysyłka (`Invoicing\SendInvoice`) przed
  każdym POST szuka faktury po `oid`, a zajęty `oid` kończy odczytem — ponowiona wysyłka nie tworzy drugiej faktury.
- **Konto** (`Invoicing\SaveInvoicingAccount`): zapis dopiero po udanym `account()`; pusty token zostawia zapisany.
- **Kontrahenci** (`Invoicing\SyncContractors`): `sync()` = `pull()` (stronami; dopasowanie: powiązanie → token
  w `external_id` → poprawny NIP w organizacjach konta; bez dopasowania nowy kontrahent organizacji głównej przez
  `Contractors\SaveContractor`) + `pushPending()`. Konflikt — wygrywa nowsza zmiana (`updated_at` obu stron); odcisk
  `ContractorFingerprint` w powiązaniu blokuje ponowną wysyłkę, a `ContractorPushGate` — wysyłkę zapisów z pobrania.
  Kontrahent tylko lokalny (`Contractor::isInvoicingLocalOnly()`, `json_attributes.invoicing.local_only`) nie jest
  wysyłany (`pushPending()`, `PushContractorJob`, obserwator zapisu); wystawienie mu faktury zakłada klienta.
  Zapis kontrahenta organizacji z aktywnym kontem zleca `Jobs\PushContractorJob`; komenda
  `polygon:invoicing:contractors-sync {organization?}` — tylko kontrahenci, ręcznie.
- **Faktury** (`Invoicing\IssueInvoice`, `InvoiceData`, `InvoiceItemData`): kwoty na bcmath (`InvoiceAmounts`,
  grosze połówkami w górę), migawka stron, stan „w kolejce” i `Jobs\SendInvoiceJob` po zatwierdzeniu transakcji;
  odmowa — `InvoicingRejected` z polem (`items.<i>.<pole>`). Błąd przejściowy zostawia fakturę w kolejce, trwały daje
  „błąd wysyłki”; `SendInvoice::resend()`, komenda `polygon:invoicing:invoices-send [--failed]`. PDF przez serwer —
  `Invoicing\InvoicePdf`. Odczyt: `Queries\Invoices\InvoiceList` (filtry kontrahenta, stanu, rodzaju i frazy).
- **Faktury od brutto** (`InvoiceItemData::gross()`): wszystkie pozycje z ceną jednostkową brutto (`unit_price_gross`)
  albo żadna. Faktura ma wtedy `prices_gross`:
  - kwoty liczy `InvoiceAmounts::ofGross()`: brutto = ilość × cena brutto, a netto wylicza się z brutto, więc suma
    brutto zgadza się z zapłaconą kwotą;
  - Fakturownia dostaje `price_gross` i `total_price_gross` z `calculating_strategy` `keep_gross`, bez cen netto.
- **Korekty** (`InvoiceKind::Correction`):
  - `IssueInvoice::correctPartially()` z liniami `CorrectionLine` (pozycja, zdejmowana ilość i kwota brutto)
    przyjmuje najwyżej to, co zostało po wcześniejszych korektach (`remaining()`).
  - `IssueInvoice::correct()` koryguje to, co zostało, do zera. Tę samą fakturę można korygować kilka razy, dopóki
    nie zejdzie do zera.
  - Faktura korygująca ma `corrected_invoice_id` i `correction_reason`. Każda pozycja ma `corrected_item_id`, ujemną
    ilość i kwoty oraz stan pozycji sprzed tej korekty (`before_quantity`, `before_gross`).
  - Fakturownia dostaje `kind` `correction` z `invoice_id` i `from_invoice_id` faktury korygowanej. Każda pozycja
    niesie różnicę z treścią przed korektą (`correction_before_attributes` — stan sprzed korekty) i po niej
    (`correction_after_attributes` — stan sprzed korekty plus różnica).
  - Korekta czeka w kolejce jako błąd przejściowy, dopóki faktura korygowana nie ma `external_id`.
  - Korekt nie pobiera się z Fakturowni (`InvoiceKind::importable()`).
- **Pobieranie faktur** (`Invoicing\ImportInvoices`): faktury VAT i pro forma (`kinds[]`) wystawione od 1 stycznia
  poprzedniego roku, z pozycjami, od ostatnio zmienionych (`order=updated_at.desc` — API nie filtruje po dacie zmiany);
  pobranie przyrostowe kończy się na pierwszej fakturze niezmienionej od `invoices_synced_at` (zapas 10 minut).
  `Integrations\Fakturownia\RemoteInvoiceMapper` czyta fakturę (kwoty z Fakturowni, stawki przez
  `TaxRateCode::parse()` — `zw`, `np`, `disabled`, procent; inne rodzaje i nieznana stawka → `RemoteInvoiceRejected`,
  wpis w raporcie). Faktura z naszym `oid` albo `external_id` wystawiona w aplikacji dostaje tylko stan z Fakturowni
  i brakujące identyfikatory; pobrana wcześniej — aktualizację z pozycjami, gdy zmieniła się w Fakturowni; nowa —
  `source` Fakturownia, stan „wysłana”, organizacja główna. Nabywca: powiązanie klienta → NIP w organizacjach konta →
  nowy kontrahent z klienta (`clientById()` + `SyncContractors::pullOne()`) albo z danych nabywcy na fakturze bez
  klienta (przy zamkniętej bramce — bez wysyłki zwrotnej). Pobranej faktury aplikacja nie wysyła ani nie ponawia.
- **Synchronizacja w dwóch trybach** (`Invoicing\SyncInvoicing::run(konto, Enums\InvoicingSyncTrigger)`):
  kontrahenci (`SyncContractors::sync()`), faktury (`ImportInvoices`), zlecenie wysyłki faktur „w kolejce”; raport
  (`InvoicingSyncReport::toArray()`, także z błędem) w `last_sync_report`. Automatycznie: komenda
  `polygon:invoicing:sync {organization?} {--force}` raz na dobę o `polygon.invoicing.sync_at` (`INVOICING_SYNC_AT`,
  domyślnie 02:30) dla kont z `auto_sync` (`--force` — także pozostałych). Na żądanie: `Jobs\SyncInvoicingJob`
  (jedna synchronizacja konta naraz, bez ponowień).
- **Wdrożenie**: kolejka z działającym workerem (bez niego faktury i synchronizacja na żądanie czekają w kolejce),
  cron `schedule:run` co minutę (bez niego nie ruszy synchronizacja nocna). Teksty: `invoicing.*`, `enums.invoice_*`,
  `enums.payment_method`, `enums.invoicing_provider`, `enums.invoicing_sync_trigger`.

## 22. Nadawca „noreply” organizacji

Organizacja główna klienta (jak konto Fakturowni — `Mail\NoreplyMailboxAccounts::root()`) może nadpisać ustawienia
SMTP z `.env` dla poczty wysyłanej w jej imieniu (np. powiadomienia do pacjentów), własnym adresem nadawcy
(`noreply@klinika.pl`); jednostki podrzędne korzystają z niego. Bez wiersza albo z pustym `host` — mailer domyślny
z `.env` (`config('mail.default')`).

| Tabela | Model | Kolumny domenowe |
| --- | --- | --- |
| `noreply_mailbox_accounts` | `Models\NoreplyMailboxAccount` | `organization_id` (unikalne — organizacja główna), `host` (pusty — nadpisanie wyłączone, `overridesMail()`), `port`, `encryption` (ssl/tls/null), `username`, `password` (cast `encrypted`, `$hidden`), `from_address`, `last_error` |

- **Zapis** (`Mail\SaveNoreplyMailboxAccount`): puste hasło zostawia zapisane; bez eager-check połączenia przy
  zapisie — weryfikacja jest osobną akcją (test wysyłki, ekran ustawień).
- **Wysyłka**: `Mail\NoreplyMailer::send()` — testowa wiadomość (MailManager::build(), bez rejestrowania w
  `config('mail.mailers')`); `Mail\OrganizationMailer::mailerFor()` — mailer organizacji dla innego kodu (`null` —
  wywołujący wraca do mailera domyślnego). Poczta systemowa konta strefy (reset PIN, zablokowane konto —
  `Mail\PinResetMail` i pokrewne) nie przechodzi przez ten resolver — nie jest związana z żadną organizacją.
- **Uprawnienie i interfejs**: ekran ustawień i jego uprawnienie daje paczka strefy, jak integracja Fakturowni.
- **Odbiór IMAP** (bez własnej tabeli — skrzynki trzymają paczki): `Contracts\ImapClient` → `Mail\Imap\ImapEngineClient`
  (`directorytree/imapengine-laravel`). Paczka podaje `Mail\Imap\ImapSettings` (host, port, szyfrowanie, login,
  hasło — `#[SensitiveParameter]`, folder) i dostaje `Mail\Imap\ImapMessage` (UID, Message-ID, nadawca, temat, treść
  jako czysty tekst — HTML przez `Mail\Imap\HtmlText`, data, przeczytana, nagłówki wątku). Zasady: tylko host
  publiczny (`Security\PublicHost`, tuż przed połączeniem), szyfrowanie wymagane (`ssl` albo STARTTLS dla `tls`;
  `MailEncryption::options(allowNone: false)` w formularzach), certyfikat zawsze weryfikowany, wiadomości bez
  oznaczania jako przeczytane, bez załączników; `move()` przenosi przetworzone UID do folderu archiwum (tworzy go).
  Błędy to `Mail\Imap\ImapUnavailable` z komunikatem serwera (login i hasło zamaskowane przez ImapEngine), a błąd
  nieoczekiwany — tylko ogólny tekst `imap.unreadable`, bez treści wiadomości.
- **Skrzynka IMAP w paczce** — tabela paczki, ale pola i zasady z polygonu (jedno źródło dla wszystkich paczek):
  model dziedziczy po `Models\ImapMailbox` (kolumny `host`, `port`, `encryption`, `username`, `password`, `folder`;
  hasło castem `encrypted` i zawsze ukryte w serializacji, `imapSettings()` dla `Contracts\ImapClient`; własne casty
  przez `[...parent::casts(), ...]`, cast `encryption` — enum albo tekst — zostaje w modelu paczki), formularz waliduje
  `Mail\Imap\ImapSettingsRules::rules($passwordRequired)` (host publiczny, szyfrowanie wymagane), a testy paczki
  podmieniają klienta na `Tests\Fixtures\Mail\FakeImapClient`. Paczka nie trzyma własnego klienta, kontraktu ani
  flagi weryfikacji certyfikatu.

## 23. Dokumenty prawne

| Tabela | Model | Kolumny domenowe |
| --- | --- | --- |
| `legal_documents` | `Models\LegalDocument` | `document` (`Enums\LegalDocumentType`: `cookies`, `privacy`, `gdpr`), `version` (null — szkic), `published_at`; tytuł i treść Markdown w `json_i18n` jako `{język: {title, body}}` |

- **Zmiany** (`Legal\LegalDocuments`): jeden szkic dokumentu (zaczyna się od treści bieżącej wersji), zapis tytułu
  i treści w językach interfejsu i publikacja szkicu jako kolejnej wersji — tylko z tytułem i treścią w języku
  domyślnym (inaczej `LegalDocumentRejected`). Opublikowanej wersji się nie zmienia. Publikacja z panelu zapisuje imię
  i nazwisko publikującego konta w `json_attributes.published_by` (`LegalDocument::publishedBy()`; null — publikacja bez
  konta, np. z seedera).
- **Odczyty** (`Queries\Legal\LegalDocumentVersions`): bieżąca wersja, szkic, opublikowane od najnowszej i dokumenty
  z opublikowaną wersją.
- **Pierwsze wersje**: `LegalDocumentsSeeder` (w `DatabaseSeeder`, komenda `polygon:legal:seed`) publikuje szablony
  `database/seeders/legal/<język>/<dokument>.md` (pierwszy wiersz `# Tytuł`) w każdym włączonym języku interfejsu,
  który ma plik, z administratorem danych `LEGAL_CONTROLLER_NAME` i `LEGAL_CONTROLLER_EMAIL`; dokument z wersją albo
  szkicem zostaje bez zmian, a każda publikacja szablonu trafia do logu jako ostrzeżenie do sprawdzenia treści.

## 24. Zadania konta

| Tabela | Model | Kolumny domenowe |
| --- | --- | --- |
| `account_tasks` | `Models\AccountTask` | pełny, z historią i pulą id; `zone` i `account_id` (konto w tabeli kont tej strefy — właściciel listy, `Tasks\TaskOwner`), `issue` (kolejny numer w koncie, unikalny z `zone` i `account_id`, niepowtarzany po usunięciu), `status` (`Enums\TaskStatus`: `open`, `in_progress`, `check`, `done` — stan dziedzinowy, nie stan rekordu), `title`, `description`, `due_on`, `completed_at`, `json_commits` (linki do commitów) |

- **Zmiany** (`Tasks\AccountTasks`): dodanie z numerem (`nextIssue()` z blokadą w transakcji), zmiana treści, przejścia
  stanu (otwarte → w toku → do sprawdzenia z commitami → wykonane, wykonane → otwarte) i usunięcie (soft delete).
  Adres strony, z której zadanie zapisano, trafia do `json_attributes.source_url`; rodzaj zadania (`Enums\TaskKind` —
  pomijane w `json_attributes.kind`, gdy zwykłe) i dane formularza strony w chwili zgłoszenia (para nazwa/wartość)
  do `json_attributes.form_values`.
- **Odczyty** (`Queries\Tasks\AccountTaskList`): niewykonane (do sprawdzenia na końcu), ostatnio wykonane i zadanie po
  tokenie — zawsze w obrębie jednego konta.

## 25. Zgłoszenia sygnalistów

Kanał zgłoszeń wewnętrznych według ustawy o ochronie sygnalistów, dla każdej organizacji
(`Whistleblowing\Whistleblowing`).

| Tabela | Model | Rola |
| --- | --- | --- |
| `whistleblower_reports` | `Models\WhistleblowerReport` | rejestr zgłoszeń: numer `SYG/RRRR/NNNN`, skrót kodu sprawy, dziedzina (`Enums\WhistleblowingCategory` — obszary art. 3 ustawy), stan, terminy i daty, przechowywanie do |
| `whistleblower_messages` | `Models\WhistleblowerMessage` | wiadomości sygnalista ↔ osoba przyjmująca zgłoszenia |

Zgłoszenie i sprawa:
- **Formularz publiczny:** `polygon.whistleblowing.create`, `/polygon/sygnalista/{token organizacji}`. Organizacja
  hero i nieaktywna dają 404.
- **Zgłoszenie anonimowe:** dane sygnalisty są dobrowolne; bez nich zgłoszenie jest anonimowe.
- **Kod sprawy** (`Whistleblowing\CaseCodes`): 20 znaków pokazanych raz, po przekierowaniu z sesji (nie w adresie).
  W bazie jest tylko skrót HMAC z kluczem aplikacji.
- **Sprawa pod kodem:** `polygon.whistleblowing.case`. Kod idzie tylko w POST, z limitem 10 żądań na minutę.
  Sygnalista widzi stan, terminy, informację zwrotną i wiadomości oraz może odpisać.
- **Szyfrowanie:** treść, dane stron, działania następcze, informacja zwrotna i wiadomości mają cast `encrypted`
  (klucz aplikacji). Tabele historii przechowują tylko szyfrogram.
- **Terminy:** potwierdzenie w 7 dni, informacja zwrotna w 3 miesiące od przyjęcia.

Rejestr w panelu („Zgłoszenia sygnalistów”):
- Dostęp wymaga uprawnienia `whistleblowing.manage` i dodatkowo roli `whistleblowing` (`BaseRole::Whistleblowing`)
  w bieżącej organizacji. Role z `*` (właściciel — `whistleblowing.manage` jest w jego `except`, hero) rejestru nie
  widzą.
- Działania: potwierdzenie przyjęcia, wiadomość do sygnalisty, opis działań następczych (tylko w rejestrze) i
  zamknięcie z informacją zwrotną.

Przechowywanie:
- Zamknięte zgłoszenie jest przechowywane do końca roku zamknięcia plus 3 lata (`retain_until`).
- Codziennie `polygon:whistleblowing:prune` usuwa przeterminowane zgłoszenia trwale, razem z wiadomościami i wierszami
  historii.
- Panel nie wysyła maili do sygnalisty: anonimowy kontakt idzie tylko przez kod sprawy.

## 26. Synchronizacja słowników, Rejestr Produktów Leczniczych i ICD-10

Wspólny silnik (`DictionarySync\`) dla słowników pobieranych ze źródeł zewnętrznych — w polygon RPL i ICD-10 (oba
scentralizowane: współdzielony zasób, zarządzany z panelu `/polygon`, niezależnie od strefy, która o aktualizację
prosi). Słownik implementuje `Contracts\SyncableDictionary` (`sync(string $syncToken, TemporaryFiles $files):
DictionarySyncResult`; `update()` z `Contracts\DictionaryUpdater` daje trait `RunsThroughSyncRunner`) i rejestruje się
w `DictionaryUpdates\DictionaryUpdaters`.

| Tabela | Model | Kolumny domenowe |
| --- | --- | --- |
| `dictionary_syncs` | `DictionarySync` | `dictionary` (klucz słownika), `status` (`Enums\DictionarySyncStatus`), `trigger` (`Enums\DictionarySyncTrigger`), `zone`, `account_id` (bez klucza obcego), `sync_token`, `source` (nullable — tylko słowniki z więcej niż jednym źródłem, np. ICD-10: `api`/`file`), `result` (JSON `DictionarySyncResult`), `error`, `started_at`, `finished_at`, `duration_ms` |
| `medicinal_products` | `MedicinalProduct` | `rpl_id` (UNIQUE), `name`, `common_name`, `strength`, `form`, `kind`, `atc_codes`, `marketing_authorisation_holder`, `authorisation_number`, `authorisation_validity`, `procedure_type`, `last_sync_token` |
| `medicinal_product_packages` | `MedicinalProductPackage` | `medicinal_product_id`, `source_id` (UNIQUE z produktem), `name` (opis jednostek), `gtin` (nullable, bez UNIQUE), `availability_category`, `last_sync_token` |
| `icd_codes` | `IcdCode` | `system` (np. `icd10`), `code` (UNIQUE z systemem), `parent_code`, `last_sync_token` |

Przebieg:
- **Start** — `DictionarySyncs::begin()` zakłada wpis „trwa” (najwyżej jeden na słownik, `lockForUpdate`; przebieg
  starszy niż `polygon.dictionary_sync.unique_for` uznaje się za przerwany), inaczej `DictionarySyncBusy`; `start()`
  dodatkowo wysyła `RunDictionarySync` (`ShouldBeUnique` po kluczu słownika). Wejścia: panel (`Admin`), strefa wprost
  (`Zone`), komenda i harmonogram (`Schedule`), zatwierdzona prośba (`Request` — `DictionaryUpdateRequests::run()`
  z kontem i strefą prośby, od razu w zadaniu prośby).
- **Wykonanie** — `DictionarySyncRunner::run()` jest jedynym miejscem zapisu stanu: wynik („zakończona”) albo błąd
  („nieudana”), czas trwania; pliki tymczasowe przebiegu usuwa zawsze (`finally`).
- **Zapis** — `DictionaryUpsert`: paczki po `polygon.dictionary_sync.batch_size` (500); przed paczką jedno zapytanie o
  istniejące klucze dzieli wiersze na dodane, zmienione (inny `checksum` liczony jak przy zapisie modelu — §10 — albo
  rekord wycofany / usunięty) i bez zmian (tylko `total`, sam `last_sync_token`). `deactivateMissing()` wycofuje
  (`is_active = false`, przez model — checksum i historia) rekordy, których przebieg nie widział. Nic nie jest
  kasowane. `last_sync_token` jest kolumną techniczną poza sumą kontrolną (`ColumnNames::CHECKSUM_EXCLUDED`).
- **Odczyt** — `Queries\DictionarySyncs\LatestDictionarySync::for($klucz)`: ostatni przebieg globalnie, z opisem
  inicjatora (nazwa konta strefy; bez konta — etykieta sposobu uruchomienia; brak konta — „konto usunięte”).

RPL (`MedicinalProducts\`): źródło `Contracts\MedicinalProductSource` (domyślnie `RplXmlReport` — pełny raport XML
eksportu danych v6 z `polygon.medicinal_products.url`, pobierany strumieniowo i czytany `XMLReader` po jednym
produkcie; ucięty albo uszkodzony plik kończy przebieg błędem, zanim cokolwiek zostanie wycofane). `MedicinalProductsUpdater`
(klucz `medicinal-products`) zapisuje paczkę produktów i ich opakowań w transakcji; opakowania skasowane w rejestrze nie
trafiają do zapisu. Wycofania liczone raz, na końcu przebiegu: najpierw produkty, potem opakowania. Komenda
`polygon:medicinal-products:sync` (`--now` — bez kolejki); harmonogram w niedzielę o
`polygon.medicinal_products.schedule_at` (`MEDICINAL_PRODUCTS_SCHEDULE`, `MEDICINAL_PRODUCTS_SCHEDULE_AT`). Zakładka
panelu: docs/panel.md → „Słowniki”.

ICD-10 (`Icd\`): słownik klasyfikacji chorób z Centrum e-Zdrowia — zasób FHIR w JSON (ValueSet albo CodeSystem,
`polygon.icd10.url`, domyślnie `isus.ezdrowie.gov.pl/smpl/ValueSet-PLICD10.json`) czytany rekurencyjnie
(`Icd\IcdUpdater::concepts()`); zapis przez `Icd\IcdImporter::store()` (ten sam import normalizuje wiersze importu
w panelu — plik rozpoznawany po zawartości: ZIP albo XML eksportu wyszukiwarki RSK3 Centrum e-Zdrowia, czytany
strumieniowo przez `XMLReader` jak `MedicinalProducts\RplXmlReport`, albo własny plik CSV administratora). Serwer
CeZ wymaga certyfikatu klienta już na poziomie uzgadniania TLS (`polygon.icd10.cert*` —
`ICD10_CERT`, `ICD10_CERT_KEY`, `ICD10_CERT_PASSWORD`; bez certyfikatu żądanie kończy się błędem uzgadniania, zanim
dojdzie do warstwy HTTP). Gdy FHIR jest niedostępny albo zwróci zasób bez kodów (`Icd\IcdUnavailable`), `sync()`
sięga po rezerwowe źródło bez certyfikatu — wewnętrzne, nieudokumentowane API wyszukiwarki RSK3
(`Icd\RskFileSource`, `polygon.icd10.rsk_url`/`rsk_hcd`): `GET /api/rsk/resource/basic-info/{hcd}` daje listę
plików, z których liczy się tylko nieedukacyjny XML z datą w nazwie (`..._v{RRRR}_{MM}_{DD}`); najnowszy, jeszcze
nie zarchiwizowany (`Icd\IcdArchive::exists()`) pobiera `POST /api/rsk/file/download` (ZIP w base64) i importuje
przez `Icd\IcdImporter::import()` jak przy ręcznym uploadzie. Plik już zaimportowany kończy przebieg bez zmian i
bez wycofywania (bez świeżego pełnego stanu słownika z tego przebiegu wycofanie byłoby błędne). Źródło przebiegu
(`Icd\IcdUpdater::SOURCE_API`/`SOURCE_FILE`) trafia do `dictionary_syncs.source`; `probe()` sprawdza samo
połączenie z FHIR, bez zapisu, do przycisku diagnostycznego panelu. Komenda `polygon:icd:sync` (`--now` — bez
kolejki); harmonogram w niedzielę o `polygon.icd10.schedule_at` (`ICD10_SCHEDULE`, `ICD10_SCHEDULE_AT`). Zakładka
panelu: docs/panel.md → „Słowniki”.
Strefa (np. przychodni), która ICD-10 używa, trzyma tylko podpowiedzi (`Queries\Dictionaries\IcdCodeList::find()`) i prośbę
o aktualizację (`DictionaryUpdates\DictionaryUpdateRequests`) — tak jak przy RPL, bez własnej kopii słownika ani
bezpośredniej synchronizacji.
