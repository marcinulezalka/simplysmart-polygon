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

namespace Simplysmart\Polygon\Consent;

/**
 * Przeglądarka z instrukcją zarządzania plikami cookies — sekcja „Ustawienia przeglądarki” polityki cookies
 * (`polygon.cookies`) i odnośnik w oknie „Ustawienia cookies”. Nazwy przeglądarek są własne, bez tłumaczenia.
 */
enum BrowserCookieHelp: string
{
    case Chrome = 'Google Chrome';
    case Firefox = 'Mozilla Firefox';
    case Safari = 'Safari';
    case Edge = 'Microsoft Edge';
    case Opera = 'Opera';

    /** Strona pomocy producenta o blokowaniu i usuwaniu plików cookies. */
    public function url(): string
    {
        return match ($this) {
            self::Chrome => 'https://support.google.com/chrome/answer/95647',
            self::Firefox => 'https://support.mozilla.org/kb/clear-cookies-and-site-data-firefox',
            self::Safari => 'https://support.apple.com/guide/safari/sfri11471/mac',
            self::Edge => 'https://support.microsoft.com/microsoft-edge/63947406-40ac-c3b8-57b9-2a946a29ae09',
            self::Opera => 'https://help.opera.com/en/latest/web-preferences/#cookies',
        };
    }
}
