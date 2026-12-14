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

namespace Simplysmart\Polygon\Deploy\PrivatePackages;

/**
 * Lista paczek z konfiguracji albo opcji (`DEPLOY_WITHOUT`, `--without=`): nazwy rozdzielone przecinkami lub spacjami;
 * nazwa bez dostawcy (`shop`) oznacza `simplysmart/shop`.
 */
final class PackageNames
{
    private const string DEFAULT_VENDOR = 'simplysmart/';

    /**
     * @return list<string> Pełne nazwy paczek, bez powtórzeń, w kolejności z listy.
     */
    public static function parse(string $value): array
    {
        $names = preg_split('/[\s,]+/', $value, -1, PREG_SPLIT_NO_EMPTY) ?: [];

        return array_values(array_unique(array_map(
            static fn(string $name): string => str_contains($name, '/') ? $name : self::DEFAULT_VENDOR . $name,
            $names,
        )));
    }
}
