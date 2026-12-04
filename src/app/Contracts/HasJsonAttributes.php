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

namespace Simplysmart\Polygon\Contracts;

/**
 * Rekord z kolumną `json_attributes` (Models\Concerns\HasStandardColumns): odczyt i zapis kluczy pierwszego poziomu.
 */
interface HasJsonAttributes
{
    /**
     * Wartość klucza pierwszego poziomu `json_attributes` albo null.
     */
    public function jsonAttribute(string $key): mixed;

    /**
     * Zapisuje klucze pierwszego poziomu (wartość null usuwa klucz).
     *
     * @param array<string, mixed> $attributes
     */
    public function putJsonAttributes(array $attributes): void;
}
