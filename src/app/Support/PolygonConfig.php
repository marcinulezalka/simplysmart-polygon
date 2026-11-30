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

    /** Config strefy `polygon` (Providers\PolygonZoneServiceProvider). */
    public const string ZONE = self::KEY . '.zone';

    /** Zestawy ikon Iconify dozwolone do wyboru przez użytkownika (`POLYGON_ICON_SETS`; Icons\IconCatalog). */
    public const string ICON_SETS = self::KEY . '.icons.sets';

    /** Adres API Iconify (`POLYGON_ICONIFY_API`; Icons\IconCatalog). */
    public const string ICON_API = self::KEY . '.icons.api';

    /** Pliki instalacji projektu (`POLYGON_INSTALL_FILES`). */
    public const string INSTALL_FILES = self::KEY . '.install.files';

    /** Skrzynka powiadamiana o zapisach na starcie Polygon (`POLYGON_PRELAUNCH_NOTIFY_EMAIL`). */
    public const string PRELAUNCH_NOTIFY_EMAIL = self::KEY . '.prelaunch.notify_email';

    /** Administrator danych w politykach strony startowej (`POLYGON_PRELAUNCH_CONTROLLER`). */
    public const string PRELAUNCH_CONTROLLER = self::KEY . '.prelaunch.controller';

    /** Skrzynka do spraw danych osobowych w politykach strony startowej (`POLYGON_PRELAUNCH_PRIVACY_EMAIL`). */
    public const string PRELAUNCH_PRIVACY_EMAIL = self::KEY . '.prelaunch.privacy_email';

    public const string HMAC_KEY = self::KEY . '.security.hmac_key';

    public const string TRUSTED_PROXIES = self::KEY . '.security.trusted_proxies';
}
