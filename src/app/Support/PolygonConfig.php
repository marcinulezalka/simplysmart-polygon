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

namespace Simplysmart\Polygon\Support;

/**
 * Klucze configu paczki (`config/polygon.php`, scalany pod KEY przez PolygonServiceProvider); kod czyta config tylko
 * przez te stałe, nie literały.
 */
final class PolygonConfig
{
    public const string KEY = 'polygon';

    /** Administrator danych w pierwszych wersjach dokumentów prawnych (`LEGAL_CONTROLLER_NAME`). */
    public const string LEGAL_CONTROLLER_NAME = self::KEY . '.legal.controller.name';

    /** E-mail administratora danych w pierwszych wersjach dokumentów prawnych (`LEGAL_CONTROLLER_EMAIL`). */
    public const string LEGAL_CONTROLLER_EMAIL = self::KEY . '.legal.controller.email';

    /** Adres Web API NBP (`NBP_API_URL`; ExchangeRates\NbpTableA). */
    public const string NBP_URL = self::KEY . '.exchange_rates.nbp_url';

    /** Limit czasu zapytania do NBP w sekundach (`NBP_API_TIMEOUT`). */
    public const string EXCHANGE_RATES_TIMEOUT = self::KEY . '.exchange_rates.timeout_seconds';

    /** Ile dni wstecz uzupełnia synchronizacja kursów (`EXCHANGE_RATES_DAYS_BACK`). */
    public const string EXCHANGE_RATES_DAYS_BACK = self::KEY . '.exchange_rates.days_back';

    /** Godzina synchronizacji kursów w dni robocze (`HH:MM`, `EXCHANGE_RATES_SCHEDULE_AT`; pusta — bez harmonogramu). */
    public const string EXCHANGE_RATES_SCHEDULE_AT = self::KEY . '.exchange_rates.schedule_at';

    /** Adres API Nager.Date (`HOLIDAYS_API_URL`; Holidays\NagerDate). */
    public const string NAGER_URL = self::KEY . '.holidays.nager_url';

    /** Limit czasu zapytania do Nager.Date w sekundach (`HOLIDAYS_API_TIMEOUT`). */
    public const string HOLIDAYS_TIMEOUT = self::KEY . '.holidays.timeout_seconds';

    /** Comiesięczna synchronizacja świąt w harmonogramie (`HOLIDAYS_SCHEDULE`). */
    public const string HOLIDAYS_SCHEDULE = self::KEY . '.holidays.schedule';

    /** Wielkość paczki zapisu synchronizacji słowników (`DICTIONARY_SYNC_BATCH_SIZE`; DictionarySync\DictionaryUpsert). */
    public const string DICTIONARY_SYNC_BATCH_SIZE = self::KEY . '.dictionary_sync.batch_size';

    /** Limit czasu zapytania HTTP synchronizacji słownika w sekundach (`DICTIONARY_SYNC_TIMEOUT`). */
    public const string DICTIONARY_SYNC_TIMEOUT = self::KEY . '.dictionary_sync.timeout_seconds';

    /** Liczba ponowień zapytania HTTP synchronizacji słownika (`DICTIONARY_SYNC_RETRIES`). */
    public const string DICTIONARY_SYNC_RETRIES = self::KEY . '.dictionary_sync.retries';

    /** Po ilu sekundach przebieg „trwa” uznaje się za przerwany (`DICTIONARY_SYNC_UNIQUE_FOR`). */
    public const string DICTIONARY_SYNC_UNIQUE_FOR = self::KEY . '.dictionary_sync.unique_for';

    /** Adres pełnego raportu XML Rejestru Produktów Leczniczych (`MEDICINAL_PRODUCTS_URL`). */
    public const string MEDICINAL_PRODUCTS_URL = self::KEY . '.medicinal_products.url';

    /** Cotygodniowa synchronizacja Rejestru Produktów Leczniczych w harmonogramie (`MEDICINAL_PRODUCTS_SCHEDULE`). */
    public const string MEDICINAL_PRODUCTS_SCHEDULE = self::KEY . '.medicinal_products.schedule';

    /** Godzina cotygodniowej synchronizacji RPL (`HH:MM`, `MEDICINAL_PRODUCTS_SCHEDULE_AT`). */
    public const string MEDICINAL_PRODUCTS_SCHEDULE_AT = self::KEY . '.medicinal_products.schedule_at';

    /** Adres zasobu FHIR słownika ICD-10 z Centrum e-Zdrowia (`ICD10_URL`). */
    public const string ICD10_URL = self::KEY . '.icd10.url';

    /** Certyfikat klienta mTLS wymagany przez serwer CeZ (`ICD10_CERT`). */
    public const string ICD10_CERT = self::KEY . '.icd10.cert';

    /** Klucz prywatny certyfikatu klienta (`ICD10_CERT_KEY`). */
    public const string ICD10_CERT_KEY = self::KEY . '.icd10.cert_key';

    /** Hasło certyfikatu klienta (`ICD10_CERT_PASSWORD`). */
    public const string ICD10_CERT_PASSWORD = self::KEY . '.icd10.cert_password';

    /** Cotygodniowa synchronizacja słownika ICD-10 w harmonogramie (`ICD10_SCHEDULE`). */
    public const string ICD10_SCHEDULE = self::KEY . '.icd10.schedule';

    /**
     * Adres bazowy wyszukiwarki RSK3 Centrum e-Zdrowia (`ICD10_RSK_URL`) — rezerwowe źródło ICD-10
     * (Icd\RskFileSource), gdy FHIR (ICD10_URL) jest niedostępny; bez certyfikatu klienta.
     */
    public const string ICD10_RSK_URL = self::KEY . '.icd10.rsk_url';

    /** Kod zasobu (`hcd`) słownika ICD-10 w RSK3 (`ICD10_RSK_HCD`). */
    public const string ICD10_RSK_HCD = self::KEY . '.icd10.rsk_hcd';

    /** Godzina cotygodniowej synchronizacji ICD-10 (`HH:MM`, `ICD10_SCHEDULE_AT`). */
    public const string ICD10_SCHEDULE_AT = self::KEY . '.icd10.schedule_at';

    /** Godzina nocnej synchronizacji z systemem fakturowym (`HH:MM`, `INVOICING_SYNC_AT`). */
    public const string INVOICING_SYNC_AT = self::KEY . '.invoicing.sync_at';

    /** Domyślna godzina nocnej synchronizacji z systemem fakturowym. */
    public const string INVOICING_SYNC_AT_DEFAULT = '02:30';

    /** Waluta aplikacji (ISO 4217, `APP_CURRENCY`). */
    public const string CURRENCY = self::KEY . '.locale.currency';

    /** Języki interfejsu (`APP_LOCALES`). */
    public const string LOCALES = self::KEY . '.locale.enabled';

    /** Kraj aplikacji (ISO 3166-1 alpha-2, `APP_COUNTRY`). */
    public const string COUNTRY = self::KEY . '.localization.country';

    /** Stawka VAT bez słownika (`APP_DEFAULT_VAT`). */
    public const string VAT_PERCENT = self::KEY . '.localization.vat_percent';

    /** Strefa czasowa aplikacji (IANA, `APP_TIMEZONE`; pusta — strefa frameworka). */
    public const string TIMEZONE = self::KEY . '.localization.timezone';

    /** Ustawienia logowania stref (domyślne; strefa nadpisuje kluczem `auth`). */
    public const string AUTH = self::KEY . '.auth';

    /** Czas życia sesji strefy z logowaniem w minutach (`ZONE_SESSION_LIFETIME`). */
    public const string SESSION_LIFETIME = self::KEY . '.zones.session_lifetime';

    /** Domyślny hash sesji w adresie stref z logowaniem, gdy strefa nie poda własnego `url_key` (`ZONE_URL_KEY`). */
    public const string ZONE_URL_KEY = self::KEY . '.zones.url_key';

    /** Dysk plików osobistych szyfrowanych kluczem aplikacji (Files\EncryptedFiles: awatar, podpis, pieczątka). */
    public const string ENCRYPTED_DISK = self::KEY . '.files.encrypted_disk';

    /** Najwięcej stron jednego skanu z kamery (`SCANNER_MAX_PAGES`; Scanner\ScanPages). */
    public const string SCANNER_MAX_PAGES = self::KEY . '.scanner.max_pages';

    /** Największa strona skanu z kamery w kilobajtach (`SCANNER_MAX_PAGE_KB`; Scanner\ScanPages). */
    public const string SCANNER_MAX_PAGE_KILOBYTES = self::KEY . '.scanner.max_page_kilobytes';

    /** Dysk logo organizacji (Organizations\OrganizationLogo). */
    public const string ORGANIZATION_LOGO_DISK = self::KEY . '.organizations.logo_disk';

    /** Config strefy `polygon` (Providers\PolygonZoneServiceProvider). */
    public const string ZONE = self::KEY . '.zone';

    /** Zestawy ikon Iconify dozwolone do wyboru przez użytkownika (`POLYGON_ICON_SETS`; Icons\IconCatalog). */
    public const string ICON_SETS = self::KEY . '.icons.sets';

    /** Adres API Iconify (`POLYGON_ICONIFY_API`; Icons\IconCatalog). */
    public const string ICON_API = self::KEY . '.icons.api';

    /** Pliki instalacji projektu (`POLYGON_INSTALL_FILES`). */
    public const string INSTALL_FILES = self::KEY . '.install.files';

    /** Publiczna witryna Polygon — strona startowa i artykuły — na tym wdrożeniu (`POLYGON_PUBLIC_SITE`). */
    public const string PUBLIC_SITE = self::KEY . '.prelaunch.public_site';

    /** Skrzynka powiadamiana o zapisach na starcie Polygon (`POLYGON_PRELAUNCH_NOTIFY_EMAIL`). */
    public const string PRELAUNCH_NOTIFY_EMAIL = self::KEY . '.prelaunch.notify_email';

    /** Administrator danych w politykach strony startowej (`POLYGON_PRELAUNCH_CONTROLLER`). */
    public const string PRELAUNCH_CONTROLLER = self::KEY . '.prelaunch.controller';

    /** Skrzynka do spraw danych osobowych w politykach strony startowej (`POLYGON_PRELAUNCH_PRIVACY_EMAIL`). */
    public const string PRELAUNCH_PRIVACY_EMAIL = self::KEY . '.prelaunch.privacy_email';

    public const string HMAC_KEY = self::KEY . '.security.hmac_key';

    public const string TRUSTED_PROXIES = self::KEY . '.security.trusted_proxies';

    /** Zwykłe statusy błędów pokazywane jako 404 (Security\ErrorMasker). */
    public const string MASKED_STATUSES = self::KEY . '.security.masked_statuses';

    /** Maskowanie błędów: true, false albo null — tylko na produkcji. */
    public const string MASK_ERRORS = self::KEY . '.security.mask_errors';

    public const string HONEYPOT_ROUTES = self::KEY . '.honeypot.routes';

    public const string HONEYPOT_FORMS = self::KEY . '.honeypot.forms';

    public const string HONEYPOT_PATHS = self::KEY . '.honeypot.paths';

    public const string HONEYPOT_FORM_MIN_SECONDS = self::KEY . '.honeypot.form_min_seconds';

    public const string HONEYPOT_BAN_MINUTES = self::KEY . '.honeypot.ban_minutes';

    public const string HONEYPOT_GET_HITS_THRESHOLD = self::KEY . '.honeypot.get_hits_threshold';

    public const string HONEYPOT_GET_HITS_WINDOW = self::KEY . '.honeypot.get_hits_window_minutes';

    public const string HONEYPOT_THROTTLE = self::KEY . '.honeypot.route_throttle_per_minute';

    public const string HONEYPOT_WHITELIST = self::KEY . '.honeypot.whitelist';

    public const string HONEYPOT_LOG_CHANNEL = self::KEY . '.honeypot.log_channel';
}
