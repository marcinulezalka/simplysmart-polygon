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
use Simplysmart\Polygon\Articles\ArticleRegistry;

/**
 * Artykuły publiczne pod `/artykuly/<tytuł>` (docs/artykuly.md): rejestr artykułów paczek (Articles\ArticleRegistry)
 * i trasy poza strefami.
 */
final class ArticlesServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(ArticleRegistry::class);
    }

    public function boot(): void
    {
        $this->loadRoutesFrom(PolygonServiceProvider::ROOT . '/routes/articles.php');
    }
}
