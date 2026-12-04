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

namespace Simplysmart\Polygon\Profile;

/**
 * Zdjęcie awatara odczytane z dysku: zawartość i typ MIME (z rozszerzenia ustalonego przy zapisie z zawartości pliku).
 */
final readonly class AvatarFile
{
    public function __construct(
        public string $contents,
        public string $mimeType,
    ) {}
}
