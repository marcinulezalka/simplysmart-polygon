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
use Simplysmart\Polygon\Documentation\Contracts\DocumentationExampleRenderer;
use Simplysmart\Polygon\Documentation\Contracts\DocumentationPageLoader;
use Simplysmart\Polygon\Documentation\DocumentationSources;
use Simplysmart\Polygon\Documentation\NullExampleRenderer;
use Simplysmart\Polygon\Documentation\StaticPageLoader;

/**
 * Wiki, Docs i Preview (docs/dokumentacja.md): rejestr źródeł (singleton — paczki dopisują swoje katalogi) i widoki
 * layoutu dokumentacji — jedyne widoki polygonu. Domyślne renderowanie strony czyta artefakt wyeksportowany
 * `simplysmart/wiki` (`wiki:export`, dev-only); `bindIf` celowo — gdy `wiki` jest zainstalowane, jego
 * `WikiServiceProvider` nadpisuje te bindingi żywym renderowaniem, niezależnie od kolejności auto-discovery
 * providerów obu paczek.
 */
final class DocumentationServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(DocumentationSources::class);
        $this->app->bindIf(DocumentationPageLoader::class, StaticPageLoader::class);
        $this->app->bindIf(DocumentationExampleRenderer::class, NullExampleRenderer::class);
    }

    public function boot(): void
    {
        $this->loadViewsFrom(PolygonServiceProvider::ROOT . '/resources/views', 'polygon');
    }
}
