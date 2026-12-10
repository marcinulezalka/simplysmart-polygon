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

namespace Simplysmart\Polygon\Whistleblowing;

use Illuminate\Config\Repository;
use Illuminate\Support\Str;

/**
 * Kod sprawy sygnalisty: 20 znaków z alfabetu bez znaków mylących (pięć grup po cztery, np. `K7QX-…`), pokazany
 * sygnaliście raz po zgłoszeniu. W bazie jest tylko skrót HMAC-SHA256 z kluczem aplikacji, więc kod nie da się odczytać
 * z bazy ani dopasować bez klucza; wielkość liter, spacje i myślniki przy sprawdzaniu nie mają znaczenia.
 */
final readonly class CaseCodes
{
    public const string ALPHABET = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';

    public const int LENGTH = 20;

    public const int GROUP = 4;

    public function __construct(private Repository $config) {}

    public function generate(): string
    {
        $code = '';
        for ($i = 0; $i < self::LENGTH; $i++) {
            $code .= self::ALPHABET[random_int(0, strlen(self::ALPHABET) - 1)];
        }

        return implode('-', str_split($code, self::GROUP));
    }

    public function hash(string $code): string
    {
        $normalized = Str::upper(preg_replace('/[^A-Za-z0-9]/', '', $code) ?? '');

        return hash_hmac('sha256', $normalized, $this->config->string('app.key'));
    }
}
