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

namespace Simplysmart\Polygon\Providers;

use Illuminate\Support\ServiceProvider;
use Simplysmart\Polygon\DictionaryUpdates\DictionaryUpdaters;

/**
 * Aktualizacje słowników po zatwierdzeniu administratora: rejestr słowników paczek (DictionaryUpdaters, singleton).
 */
final class DictionaryUpdatesServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(DictionaryUpdaters::class);
    }
}
