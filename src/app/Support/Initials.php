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
 * Inicjały osoby (awatar, kody z literami przyjmującego): pierwsze litery pierwszego i ostatniego słowa nazwy, wielkie
 * (`Anna Maria Nowak` → `AN`, `Łucja` → `Ł`); bez nazwy — pierwsza litera wartości zastępczej (np. adresu e-mail).
 */
final class Initials
{
    public static function of(string $name, string $fallback = ''): string
    {
        $words = preg_split('/\s+/u', trim($name), -1, PREG_SPLIT_NO_EMPTY) ?: [];
        $letters = array_map(static fn(string $word): string => mb_substr($word, 0, 1), count($words) > 1 ? [$words[0], $words[count($words) - 1]] : $words);

        return mb_strtoupper($letters === [] ? mb_substr(trim($fallback), 0, 1) : implode('', $letters));
    }
}
