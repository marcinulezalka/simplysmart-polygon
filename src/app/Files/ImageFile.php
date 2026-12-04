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

namespace Simplysmart\Polygon\Files;

/**
 * Obraz odczytany z prywatnego dysku (PrivateImages): zawartość i typ MIME ustalony przy zapisie z zawartości pliku.
 */
final readonly class ImageFile
{
    public function __construct(
        public string $contents,
        public string $mimeType,
    ) {}

    /**
     * Rozszerzenie pliku z typu (do nazwy załącznika, np. obrazu osadzonego w mailu).
     */
    public function extension(): string
    {
        return PrivateImages::EXTENSIONS[$this->mimeType] ?? 'bin';
    }
}
