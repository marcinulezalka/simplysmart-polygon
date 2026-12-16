<?php

declare(strict_types=1);

/**
 * This file is part of simplysmart/polygon.
 *
 * Copyright (c) 2026 Marcin Ulezalka <marcin.ulezalka@simplysmart.pl>
 *
 * Licensed under the Simplysmart Restricted Source License 1.0.
 * See the LICENSE file distributed with this source code.
 */

/*
 * Ustawienia paczki Polygon, łączone przez PolygonServiceProvider (mergeConfigFrom). Nie publikuj tego pliku do
 * projektu — zmieniaj wartości przez `.env`.
 */

$envString = static fn(string $key, string $default): string => is_scalar($value = env($key, $default)) ? (string) $value : $default;
$envInt = static fn(string $key, int $default): int => is_numeric($value = env($key)) ? (int) $value : $default;

return [

    'locale' => [

        /*
         * Waluta aplikacji (kod ISO 4217): włączona i domyślna w słowniku walut od pierwszego seedowania.
         */
        'currency' => $envString('APP_CURRENCY', 'PLN'),

        /*
         * Włączone języki interfejsu (kody rozdzielone przecinkami): tłumaczenia nazw słowników w `json_i18n`.
         */
        'enabled' => array_values(array_filter(array_map(trim(...), explode(',', $envString('APP_LOCALES', 'pl'))))),

    ],

    'localization' => [

        /*
         * Kraj aplikacji (ISO 3166-1 alpha-2), gdy słownik krajów nie ma jeszcze kraju domyślnego (is_default).
         */
        'country' => $envString('APP_COUNTRY', 'PL'),

        /*
         * Stawka VAT (procent), gdy kraj domyślny nie ma w słowniku stawki podstawowej na dany dzień.
         */
        'vat_percent' => $envString('APP_DEFAULT_VAT', '23'),

        /*
         * Strefa czasowa aplikacji (identyfikator IANA, np. Europe/Warsaw): ustawiana jako `app.timezone` i domyślna
         * strefa PHP (Localization\ApplicationTimezone), bo stockowy config/app.php ma na sztywno UTC. Pusta albo
         * nieznana — zostaje strefa frameworka.
         */
        'timezone' => $envString('APP_TIMEZONE', ''),

    ],

    'legal' => [

        /*
         * Administrator danych wpisywany do treści pierwszych wersji dokumentów prawnych (polityka prywatności,
         * klauzula RODO, polityka cookies) przez seeder `polygon:legal:seed` — imię i nazwisko albo nazwa i e-mail
         * kontaktowy. Kolejne wersje publikuje się w aplikacji (Legal\LegalDocuments), nie w configu.
         */
        'controller' => [
            'name' => $envString('LEGAL_CONTROLLER_NAME', 'Marcin Ulężałka'),
            'email' => $envString('LEGAL_CONTROLLER_EMAIL', 'support@simplysmart.pl'),
        ],

    ],

    'exchange_rates' => [

        /*
         * Kursy walut z tabeli A NBP (ExchangeRates\NbpTableA, komenda `polygon:exchange-rates:sync`): adres Web API,
         * limit czasu zapytania, ile dni wstecz uzupełnia synchronizacja i godzina w dni robocze (NBP publikuje tabelę
         * ok. 11:45–12:15; pusta wartość wyłącza harmonogram).
         */
        'nbp_url' => $envString('NBP_API_URL', 'https://api.nbp.pl/api'),
        'timeout_seconds' => $envInt('NBP_API_TIMEOUT', 15),
        'days_back' => $envInt('EXCHANGE_RATES_DAYS_BACK', 7),
        'schedule_at' => $envString('EXCHANGE_RATES_SCHEDULE_AT', '12:30'),

    ],

    'holidays' => [

        /*
         * Święta i dni wolne krajów z publicznego API Nager.Date (Holidays\NagerDate, komenda `polygon:holidays:sync`):
         * adres, limit czasu zapytania i comiesięczna synchronizacja aktywnych krajów na bieżący i następny rok.
         */
        'nager_url' => $envString('HOLIDAYS_API_URL', 'https://date.nager.at/api/v3'),
        'timeout_seconds' => $envInt('HOLIDAYS_API_TIMEOUT', 15),
        'schedule' => (bool) env('HOLIDAYS_SCHEDULE', true),

    ],

    'dictionary_sync' => [

        /*
         * Wspólny silnik synchronizacji słowników ze źródeł zewnętrznych (DictionarySync\DictionarySyncRunner):
         * wielkość paczki zapisu, limit czasu i liczba ponowień zapytania HTTP oraz czas, po którym przebieg „trwa”
         * uznaje się za przerwany (blokada zadania ShouldBeUnique i DictionarySyncs::begin()).
         */
        'batch_size' => $envInt('DICTIONARY_SYNC_BATCH_SIZE', 500),
        'timeout_seconds' => $envInt('DICTIONARY_SYNC_TIMEOUT', 120),
        'retries' => $envInt('DICTIONARY_SYNC_RETRIES', 2),
        'unique_for' => $envInt('DICTIONARY_SYNC_UNIQUE_FOR', 3600),

    ],

    'medicinal_products' => [

        /*
         * Rejestr Produktów Leczniczych (MedicinalProducts\RplXmlReport, komenda `polygon:medicinal-products:sync`):
         * adres pełnego raportu XML (numer wersji w ścieżce się zmienia) i cotygodniowa synchronizacja w nocy.
         */
        'url' => $envString('MEDICINAL_PRODUCTS_URL', 'https://rejestry.ezdrowie.gov.pl/api/rpl/medicinal-products/public-pl-report/6.0.0/overall.xml'),
        'schedule' => (bool) env('MEDICINAL_PRODUCTS_SCHEDULE', true),
        'schedule_at' => $envString('MEDICINAL_PRODUCTS_SCHEDULE_AT', '03:15'),

    ],

    'icd10' => [

        /*
         * Słownik ICD-10 z Centrum e-Zdrowia (Icd\IcdUpdater, komenda `polygon:icd:sync`): zasób FHIR (ValueSet albo
         * CodeSystem w JSON) i cotygodniowa synchronizacja w nocy. Serwer CeZ wymaga certyfikatu klienta (mTLS) —
         * bez niego uzgadnianie TLS kończy się błędem, zanim dojdzie do żądania HTTP. Gdy FHIR jest niedostępny albo
         * zwróci zasób bez kodów, IcdUpdater sięga po eksport wyszukiwarki RSK3 (Icd\RskFileSource, bez certyfikatu).
         */
        'url' => $envString('ICD10_URL', 'https://isus.ezdrowie.gov.pl/smpl/ValueSet-PLICD10.json'),
        'cert' => env('ICD10_CERT'),
        'cert_key' => env('ICD10_CERT_KEY'),
        'cert_password' => env('ICD10_CERT_PASSWORD'),
        'rsk_url' => $envString('ICD10_RSK_URL', 'https://rsk3.ezdrowie.gov.pl'),
        'rsk_hcd' => $envString('ICD10_RSK_HCD', '00CD10'),
        'schedule' => (bool) env('ICD10_SCHEDULE', true),
        'schedule_at' => $envString('ICD10_SCHEDULE_AT', '03:30'),

    ],

    'zones' => [

        /*
         * Czas życia sesji (w minutach) strefy z logowaniem, gdy strefa nie poda własnego (docs/strefy.md).
         */
        'session_lifetime' => $envInt('ZONE_SESSION_LIFETIME', 30),

        /*
         * Hash sesji w adresie po zalogowaniu (`/<slug>/<hash>/…`, Zones\ZoneUrlKey), gdy strefa nie poda własnego
         * `url_key` (docs/strefy.md) — strefa go nadpisuje swoim configiem, np. tylko w jej `.env` prywatnej paczki.
         */
        'url_key' => (bool) env('ZONE_URL_KEY', false),

    ],

    'files' => [

        /*
         * Dysk plików osobistych (Files\EncryptedFiles: zdjęcie awatara, wzór podpisu, pieczątka) — zaszyfrowane kluczem
         * aplikacji, poza katalogiem publicznym. Puste — domyślny dysk aplikacji.
         */
        'encrypted_disk' => $envString('POLYGON_ENCRYPTED_DISK', 'local'),

    ],

    'scanner' => [

        /*
         * Skaner dokumentów kamerą stacji (<x-polygon::scanner>, Http\Controllers\Account\ScannerController): najwięcej
         * stron jednego dokumentu i największa strona (zdjęcie JPEG z kamery, w kilobajtach). Iloczyn obu musi zmieścić
         * się w `post_max_size` PHP serwera (domyślnie 30 × 1024 KB = 30 MB — serwer wymaga `upload_max_filesize`
         * i `post_max_size` co najmniej 40M, z zapasem na nagłówki multipart i pozostałe pola formularza).
         */
        'max_pages' => $envInt('SCANNER_MAX_PAGES', 30),
        'max_page_kilobytes' => $envInt('SCANNER_MAX_PAGE_KB', 1024),

    ],

    'organizations' => [

        /*
         * Dysk logo organizacji (Organizations\OrganizationLogo; logo w mailach wysyłanych w imieniu organizacji).
         * Puste — domyślny dysk aplikacji.
         */
        'logo_disk' => $envString('POLYGON_ORGANIZATION_LOGO_DISK', 'local'),

    ],

    'invoicing' => [

        /*
         * Godzina (HH:MM) nocnej synchronizacji automatycznej z systemem fakturowym — kontrahenci, faktury i pro formy
         * (docs/baza-danych.md §21; wymaga crona `schedule:run`).
         */
        'sync_at' => $envString('INVOICING_SYNC_AT', '02:30'),

    ],

    'prelaunch' => [

        /*
         * Publiczna witryna Polygon (strona startowa `polygon.home` z formularzem zapisu, jej polityki prywatności
         * i cookies, artykuły `/artykuly`) — włączana tylko na wdrożeniu simplysmart.pl (`POLYGON_PUBLIC_SITE=true`).
         * Wyłączona: wejście `/<slug strefy polygon>` prowadzi do logowania panelu, reszta tych tras zwraca 404.
         */
        'public_site' => filter_var(env('POLYGON_PUBLIC_SITE', false), FILTER_VALIDATE_BOOLEAN),

        /*
         * Skrzynka, która dostaje powiadomienie o każdym zapisie na starcie Polygon (strona publiczna `polygon.home`,
         * Prelaunch\PrelaunchSignUpMail).
         */
        'notify_email' => $envString('POLYGON_PRELAUNCH_NOTIFY_EMAIL', 'support@simplysmart.pl'),

        /*
         * Administrator danych podawany w polityce prywatności i polityce cookies strony startowej
         * (`polygon.privacy`, `polygon.cookies`): pełna nazwa z adresem i skrzynka do spraw danych osobowych.
         */
        'controller' => $envString('POLYGON_PRELAUNCH_CONTROLLER', 'Marcin Ulężałka'),
        'privacy_email' => $envString('POLYGON_PRELAUNCH_PRIVACY_EMAIL', 'support@simplysmart.pl'),

    ],

    'consent' => [

        /*
         * Jak długo rejestr zgód na cookies (`cookie_consents`, Consent\ConsentRegistry) trzyma wpis — dłużej niż
         * ciasteczko zgody (Consent\ConsentCookie::LIFETIME_DAYS), żeby wykazać zgodę przez cały czas jej ważności.
         * Starsze usuwa codziennie `polygon:consent:prune`.
         */
        'retention_days' => $envInt('POLYGON_CONSENT_RETENTION_DAYS', 365),

    ],

    'event_log' => [

        /*
         * Jak długo dziennik zdarzeń kont (`account_events`, EventLog\EventLog) trzyma wpis. Starsze usuwa codziennie
         * `polygon:audit:prune`; 0 — bez usuwania. Historia zmian danych (tabele `*_history`) zostaje bez zmian.
         */
        'retention_days' => $envInt('POLYGON_EVENT_LOG_RETENTION_DAYS', 365),

    ],

    /*
     * Strefa `polygon` (konta w `polygon_accounts`, Providers\PolygonZoneServiceProvider): guard, provider kont i
     * ekrany logowania i konta, które polygon dostarcza sam sobie (`views`, layout `polygon::layouts.sign-in`) — strona
     * startowa po zalogowaniu to pulpit panelu zarządzania (`home`, Panel\PanelZoneHome; trasy w `routes/zone.php`).
     */
    'zone' => [
        'name' => 'polygon',
        'slug' => $envString('POLYGON_SLUG', 'polygon'),
        'model' => Simplysmart\Polygon\Models\PolygonAccount::class,
        'home' => Simplysmart\Polygon\Panel\PanelZoneHome::class,
        'views' => [
            'login' => 'polygon::auth.login',
            'code' => 'polygon::auth.code',
            'pin' => 'polygon::auth.pin',
            'pin_setup' => 'polygon::auth.pin-setup',
            'forgot_pin' => 'polygon::auth.forgot-pin',
            'unlock' => 'polygon::account.unlock',
            'security' => 'polygon::account.security',
            'profile' => 'polygon::account.profile',
        ],
        'mail' => [
            'views' => 'polygon::mail',
        ],
    ],

    'auth' => [

        /*
         * Logowanie stref z kontami: e-mail → kod z e-maila → PIN (przy pierwszym logowaniu ustawienie PIN-u).
         * Strefa nadpisuje dowolny klucz w swoim configu (`zone.auth`); listy `steps` i `pin.lockout_minutes`
         * zastępuje w całości.
         */
        'steps' => [
            Simplysmart\Polygon\Auth\SignIn\Steps\EmailCodeStep::class,
            Simplysmart\Polygon\Auth\SignIn\Steps\PinSetupStep::class,
            Simplysmart\Polygon\Auth\SignIn\Steps\PinStep::class,
        ],

        'code' => [
            'length' => 6,
            'ttl_minutes' => $envInt('AUTH_CODE_TTL', 10),
            'max_attempts' => 5,
            'resend_cooldown_seconds' => 60,
        ],

        'pin' => [
            /*
             * Dopuszczalna długość nowego PIN-u (cyfry), w granicach 4–16 (Auth\PinLength); wpisany istniejący PIN jest
             * sprawdzany w pełnym zakresie 4–16, więc zmiana nikogo nie blokuje.
             */
            'min_length' => $envInt('AUTH_PIN_MIN_LENGTH', Simplysmart\Polygon\Auth\PinLength::MIN),
            'max_length' => $envInt('AUTH_PIN_MAX_LENGTH', Simplysmart\Polygon\Auth\PinLength::MAX),
            'stage_ttl_minutes' => 5,
            'max_attempts' => 5,

            /*
             * Czas kolejnych blokad po błędnych PIN-ach (minuty); ostatni powtarza się. Licznik i poziom blokady
             * zeruje dopiero udane logowanie.
             */
            'lockout_minutes' => [15, 60, 1440],
        ],

        /*
         * Limity prób (max w decay_minutes), klucze cache z prefiksem strefy.
         */
        'limits' => [
            'code_requests' => ['max' => 5, 'decay_minutes' => 15],
            'account_code_requests' => ['max' => 10, 'decay_minutes' => 60],
            'code_checks' => ['max' => 10, 'decay_minutes' => 1],
            'account_code_checks' => ['max' => 20, 'decay_minutes' => 60],
            'pin_checks' => ['max' => 10, 'decay_minutes' => 1],
            'pin_changes' => ['max' => 5, 'decay_minutes' => 15],
        ],

        /*
         * Zaufane urządzenia: po kodzie z e-maila można zapamiętać przeglądarkę na `lifetime_days` dni; logowanie
         * pomija wtedy kod, ale zawsze wymaga PIN-u.
         */
        'trusted_devices' => [
            'enabled' => (bool) env('AUTH_TRUSTED_DEVICES', true),
            'lifetime_days' => $envInt('AUTH_TRUSTED_DEVICE_DAYS', 30),
            'max_per_account' => 10,
        ],

        'route_throttle_per_minute' => 20,

        'challenge_prune_hours' => 24,

        /*
         * Segment adresu strony bezpieczeństwa pod `account/` (Http\AccountRoutes::SECURITY zostaje pod tym samym
         * adresem). Strefa przechodząca na nowy widok tej strony nadpisuje go (np. `security-1`), żeby zwolnić
         * dotychczasowy adres pod nową treść we własnych trasach — bez zmiany dla pozostałych stref.
         */
        'security_path' => 'security',

        /*
         * Własne strony sekcji bezpieczeństwa: sekcja (`pin`, `recovery`, `devices`) => nazwa trasy strefy (bez jej
         * prefiksu). Akcje sekcji wracają na jej stronę (Http\SecurityPage); sekcja bez wpisu jest kotwicą strony
         * bezpieczeństwa.
         */
        'security_pages' => [],

    ],

    'icons' => [

        /*
         * Zestawy ikon Iconify (prefiksy, docs/ikony.md), z których użytkownik może wybrać ikonę elementu po nazwie
         * „zestaw:ikona” (Rules\IconName) — rozdzielone przecinkami.
         */
        'sets' => array_values(array_filter(array_map(trim(...), explode(',', $envString('POLYGON_ICON_SETS', 'lucide,fluent,tabler,healthicons,heroicons,system-uicons'))))),

        /*
         * API Iconify: sprawdzanie, czy wybrana ikona istnieje (wynik w cache), wycinki zestawów do lokalnych plików JSON
         * i SVG do generowania PNG (komendy polygon:icons:*). Przeglądarka pobiera z niego ikony wybrane przez użytkownika.
         */
        'api' => rtrim($envString('POLYGON_ICONIFY_API', 'https://api.iconify.design'), '/'),

    ],

    'install' => [

        /*
         * Pliki instalacji projektu (JSON: strefy, uprawnienia, role, konta startowe; docs/instalacja.md), stosowane po
         * pliku paczki `database/install/polygon.json` — ścieżki rozdzielone przecinkami, względem katalogu projektu.
         */
        'files' => array_values(array_filter(array_map(trim(...), explode(',', $envString('POLYGON_INSTALL_FILES', ''))))),

    ],

    'security' => [

        /*
         * Klucz HMAC indeksów ślepych (e-mail konta, PESEL), kodów logowania i tokenów zaufanych urządzeń
         * (Security\HmacKey). Pusty — APP_KEY, więc dotychczasowe indeksy zostają ważne. Osobny klucz oddziela HMAC od
         * szyfrowania (zmiana APP_KEY nie psuje wtedy indeksów), ale ustawiony na działającej bazie wymaga przeliczenia
         * indeksów (docs/strefy.md → „Bezpieczeństwo żądań”).
         */
        'hmac_key' => $envString('POLYGON_HMAC_KEY', ''),

        /*
         * Zaufane proxy przed aplikacją (adresy albo zakresy CIDR rozdzielone przecinkami, `*` — każde, REMOTE_ADDR
         * to zawsze proxy): bez nich za proxy albo CDN `$request->ip()` zwraca adres proxy i limity logowania per IP
         * stają się wspólne dla wszystkich. Puste — żadne (bezpośrednie połączenia).
         */
        'trusted_proxies' => array_values(array_filter(array_map(trim(...), explode(',', $envString('POLYGON_TRUSTED_PROXIES', ''))))),

        /*
         * Maskowanie błędów (Security\ErrorMasker): odpowiedź o statusie z `masked_statuses` zastępuje zwykła strona 404,
         * więc odwiedzający nie odróżni braku dostępu od braku strony. `true`/`false` albo puste — tylko na produkcji.
         */
        'mask_errors' => is_bool($maskErrors = filter_var(env('POLYGON_MASK_ERRORS'), FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE)) ? $maskErrors : null,

        'masked_statuses' => [401, 403, 405, 419, 429],

    ],

    'honeypot' => [

        /*
         * Pułapki na boty (Security\Honeypot), domyślnie wyłączone. `routes`: fałszywe logowanie pod adresami
         * sprawdzanymi przez boty (`paths`, `{any}` — reszta adresu; bez sesji i ciasteczek, prawdziwe trasy zawsze
         * wygrywają). `forms`: ukryte pole i zaszyfrowany czas wyświetlenia formularza logowania (`<x-polygon::honeypot />`;
         * wysłanie szybciej niż `form_min_seconds` to bot). Ban: od razu po POST na pułapkę albo wypełnionym ukrytym polu,
         * po `get_hits_threshold` wejściach GET w `get_hits_window_minutes`; trwa `ban_minutes`, zdejmuje go
         * `polygon:honeypot:unban <ip>`. W cache tylko hash IP.
         */
        'routes' => filter_var(env('POLYGON_HONEYPOT_ROUTES', false), FILTER_VALIDATE_BOOLEAN),
        'forms' => filter_var(env('POLYGON_HONEYPOT_FORMS', false), FILTER_VALIDATE_BOOLEAN),

        'paths' => [
            'login', 'admin', 'admin/{any}', 'administrator', 'administrator/{any}', 'wp-login.php', 'wp-admin',
            'wp-admin/{any}', 'xmlrpc.php', 'phpmyadmin', 'phpmyadmin/{any}', 'pma', 'user/login', 'backend', 'cms',
            '.env', '.git/{any}', 'config.php',
        ],

        'form_min_seconds' => 2,
        'ban_minutes' => $envInt('POLYGON_HONEYPOT_BAN_MINUTES', 1440),
        'get_hits_threshold' => 5,
        'get_hits_window_minutes' => 10,
        'route_throttle_per_minute' => 60,

        /*
         * Adresy i sieci (CIDR), które nigdy nie są banowane, rozdzielone przecinkami (np. biuro, monitoring).
         */
        'whitelist' => array_values(array_filter(array_map(trim(...), explode(',', $envString('POLYGON_HONEYPOT_WHITELIST', ''))))),

        /*
         * Kanał dziennika trafień i banów; gdy aplikacja go nie zdefiniuje — dzienny `storage/logs/honeypot-RRRR-MM-DD.log`.
         */
        'log_channel' => $envString('POLYGON_HONEYPOT_LOG_CHANNEL', 'honeypot'),

    ],

];
