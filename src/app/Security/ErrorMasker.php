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

use Illuminate\Contracts\Config\Repository as Config;
use Simplysmart\Polygon\Support\PolygonConfig;

/**
 * Czy odpowiedź o danym statusie ma wyglądać jak 404 (`polygon.security.masked_statuses`, domyślnie 401, 403, 405, 419,
 * 429): według `polygon.security.mask_errors`, a gdy jest puste — tylko na produkcji. Odwiedzający nie odróżni wtedy
 * braku dostępu od braku strony, więc nie pozna adresów ekranów chronionych.
 */
final readonly class ErrorMasker
{
    public function __construct(
        private Config $config,
        private bool $production,
    ) {}

    public function masks(int $status): bool
    {
        return $this->isEnabled() && in_array($status, (array) $this->config->get(PolygonConfig::MASKED_STATUSES, []), true);
    }

    private function isEnabled(): bool
    {
        $setting = $this->config->get(PolygonConfig::MASK_ERRORS);

        return is_bool($setting) ? $setting : $this->production;
    }
}
