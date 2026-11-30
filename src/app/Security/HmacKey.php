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

namespace Simplysmart\Polygon\Security;

use Illuminate\Contracts\Config\Repository;
use RuntimeException;
use Simplysmart\Polygon\Support\PolygonConfig;

/**
 * Klucz HMAC paczki: indeksy ślepe (HmacBlindIndex), kody logowania (Auth\SignIn\LoginCodeGenerator) i tokeny zaufanych
 * urządzeń (Auth\Devices\DeviceTokenIssuer). Źródło: `polygon.security.hmac_key` (POLYGON_HMAC_KEY), a gdy pusty —
 * APP_KEY (docs/strefy.md → „Bezpieczeństwo żądań”).
 */
final readonly class HmacKey
{
    private const string APP_KEY = 'app.key';

    public function __construct(
        #[\SensitiveParameter]
        public string $value,
    ) {}

    /**
     * @throws RuntimeException Gdy nie ma ani POLYGON_HMAC_KEY, ani APP_KEY.
     */
    public static function fromConfig(Repository $config): self
    {
        foreach ([PolygonConfig::HMAC_KEY, self::APP_KEY] as $key) {
            $value = $config->get($key);

            if (is_string($value) && $value !== '') {
                return new self($value);
            }
        }

        throw new RuntimeException('POLYGON_HMAC_KEY or APP_KEY is required for blind indexes, sign-in codes and trusted devices.');
    }
}
