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

namespace Simplysmart\Polygon\View;

use Simplysmart\Polygon\Providers\PolygonServiceProvider;

/**
 * Flagi krajów i języków (kod `flag_icon` słowników, np. `pl`, `gb-eng`): pliki SVG flag-icons 4:3 (MIT, licencja
 * w katalogu) hostowane w paczce (`resources/flags`). Kod spoza wzoru — brak flagi; kod spoza zestawu — neutralna
 * flaga FALLBACK.
 */
final class FlagIcons
{
    /** Wzór kodu flagi (także w adresie trasy). */
    public const string PATTERN = '[a-z0-9]+(?:-[a-z0-9]+)*';

    public const string FALLBACK = 'xx';

    public const string DIRECTORY = PolygonServiceProvider::ROOT . '/resources/flags';

    /**
     * Ścieżka pliku SVG flagi albo null (kod spoza wzoru).
     */
    public static function path(string $code): ?string
    {
        if (preg_match('/^' . self::PATTERN . '$/', $code) !== 1) {
            return null;
        }

        $path = self::DIRECTORY . '/' . $code . '.svg';

        return is_file($path) ? $path : self::DIRECTORY . '/' . self::FALLBACK . '.svg';
    }
}
