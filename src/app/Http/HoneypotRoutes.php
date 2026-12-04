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

namespace Simplysmart\Polygon\Http;

use Illuminate\Contracts\Config\Repository as Config;
use Illuminate\Routing\Router;
use Simplysmart\Polygon\Http\Controllers\HoneypotController;
use Simplysmart\Polygon\Support\PolygonConfig;

/**
 * Trasy pułapek `polygon.honeypot.<n>.show|trap` pod `polygon.honeypot.paths` (bez grupy `web`, więc bez sesji,
 * ciasteczek i CSRF; z limitem `polygon.honeypot`). Rejestrowane po wszystkich providerach, więc prawdziwa trasa
 * o tym samym adresie zawsze wygrywa. Segment `{any}` w ścieżce łapie resztę adresu (`wp-admin/{any}`).
 */
final readonly class HoneypotRoutes
{
    public const string THROTTLE = 'polygon.honeypot';

    private const string ANY = 'any';

    public function __construct(
        private Router $router,
        private Config $config,
    ) {}

    public function register(): void
    {
        $this->router->middleware('throttle:' . self::THROTTLE)->name('polygon.honeypot.')->group(function (): void {
            foreach (array_values((array) $this->config->get(PolygonConfig::HONEYPOT_PATHS, [])) as $index => $path) {
                if (! is_string($path) || $path === '') {
                    continue;
                }

                $this->router->get($path, [HoneypotController::class, 'show'])->where(self::ANY, '.*')->name("{$index}.show");
                $this->router->post($path, [HoneypotController::class, 'trap'])->where(self::ANY, '.*')->name("{$index}.trap");
            }
        });
    }
}
