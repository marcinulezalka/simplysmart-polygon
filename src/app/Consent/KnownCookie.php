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

use Illuminate\Config\Repository;
use Simplysmart\Polygon\Auth\Devices\DeviceCookie;
use Simplysmart\Polygon\View\ColorThemePreference;
use Simplysmart\Polygon\View\FontSizePreference;

/**
 * Ciasteczka, które ustawia polygon — tabela w polityce cookies (`polygon.cookies`, views/prelaunch/legal.blade.php).
 * Wszystkie są niezbędne (ConsentCategory::Necessary), więc nie czekają na zgodę. Nowe ciasteczko polygonu dopisuje
 * się tutaj, żeby polityka nie rozjechała się z kodem; ciasteczka narzędzi analitycznych i reklamowych opisuje projekt,
 * który je dodaje (nadpisując tekst polityki, lang/vendor/polygon).
 */
enum KnownCookie: string
{
    case Session = 'session';
    case Xsrf = 'xsrf';
    case ZoneSession = 'zone_session';
    case TrustedDevice = 'trusted_device';
    case Consent = 'consent';
    case Theme = 'theme';
    case FontSize = 'font_size';

    /** Nazwa ciasteczka; dla ciasteczek strefy — wzorzec z `<strefa>` w miejscu nazwy strefy. */
    public function cookieName(Repository $config): string
    {
        $sessionCookie = $config->get('session.cookie');

        return match ($this) {
            self::Session => is_string($sessionCookie) ? $sessionCookie : 'laravel_session',
            self::Xsrf => 'XSRF-TOKEN',
            self::ZoneSession => '<' . text('prelaunch.cookies.zone') . '>_session',
            self::TrustedDevice => '<' . text('prelaunch.cookies.zone') . '>' . DeviceCookie::SUFFIX,
            self::Consent => ConsentCookie::NAME,
            self::Theme => ColorThemePreference::COOKIE,
            self::FontSize => FontSizePreference::COOKIE,
        };
    }

    public function purpose(): string
    {
        return text('prelaunch.cookies.purpose.' . $this->value);
    }

    public function lifetime(): string
    {
        return text('prelaunch.cookies.lifetime.' . $this->value);
    }
}
