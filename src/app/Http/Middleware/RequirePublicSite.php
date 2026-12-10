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

namespace Simplysmart\Polygon\Http\Middleware;

use Closure;
use Illuminate\Config\Repository;
use Illuminate\Http\Request;
use Simplysmart\Polygon\Support\PolygonConfig;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * Trasy publicznej witryny Polygon (zapis ze strony startowej, jej polityki, artykuły) tylko na wdrożeniu z
 * `POLYGON_PUBLIC_SITE=true` (simplysmart.pl); na pozostałych 404 — jakby trasy nie było. Samą stronę startową
 * obsługuje Prelaunch\ShowPrelaunchController (tam wejście do strefy zamiast 404).
 */
final readonly class RequirePublicSite
{
    public function __construct(
        private Repository $config,
    ) {}

    public static function enabled(Repository $config): bool
    {
        return $config->boolean(PolygonConfig::PUBLIC_SITE);
    }

    /**
     * @param Closure(Request): Response $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        if (! self::enabled($this->config)) {
            throw new NotFoundHttpException();
        }

        return $next($request);
    }
}
