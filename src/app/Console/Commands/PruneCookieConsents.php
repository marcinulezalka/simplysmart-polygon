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

namespace Simplysmart\Polygon\Console\Commands;

use Carbon\CarbonImmutable;
use Illuminate\Config\Repository;
use Illuminate\Console\Command;
use Simplysmart\Polygon\Models\CookieConsent;

/**
 * Usuwa z rejestru zgody na cookies starsze niż `polygon.consent.retention_days` dni; uruchamiana codziennie.
 */
final class PruneCookieConsents extends Command
{
    protected $signature = 'polygon:consent:prune';

    protected $description = 'Usuwa stare wpisy rejestru zgód na cookies';

    public function handle(Repository $config): int
    {
        $before = CarbonImmutable::now()->subDays($config->integer('polygon.consent.retention_days'));
        $deleted = CookieConsent::query()->toBase()->where(CookieConsent::RECORDED_AT, '<', $before)->delete();
        $this->info("Usunięto zgód: {$deleted}");

        return self::SUCCESS;
    }
}
