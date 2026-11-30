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

use Illuminate\Contracts\Config\Repository;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Contracts\Http\Kernel as HttpKernel;
use Illuminate\Foundation\Http\Kernel;
use Illuminate\Http\Middleware\TrustProxies;
use Illuminate\Support\ServiceProvider;
use Simplysmart\Polygon\Contracts\HostResolver;
use Simplysmart\Polygon\Http\Middleware\AddSecurityHeaders;
use Simplysmart\Polygon\Security\HmacKey;
use Simplysmart\Polygon\Security\SystemHostResolver;
use Simplysmart\Polygon\Support\PolygonConfig;

/**
 * Bezpieczeństwo aplikacji (docs/strefy.md → „Bezpieczeństwo żądań”): klucz HMAC paczki (Security\HmacKey), resolver hostów
 * (Security\PublicHost), globalne nagłówki bezpieczeństwa (Http\Middleware\AddSecurityHeaders) i zaufane proxy
 * z `polygon.security.trusted_proxies` (stockowe TrustProxies frameworka, bez zmian w bootstrap/app.php).
 */
final class SecurityServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(HmacKey::class, static fn(Application $app): HmacKey => HmacKey::fromConfig($app->make(Repository::class)));
        $this->app->bind(HostResolver::class, SystemHostResolver::class);
    }

    public function boot(Repository $config): void
    {
        $this->trustProxies($config);

        if ($this->app->resolved(HttpKernel::class)) {
            $this->addSecurityHeaders($this->app->make(HttpKernel::class));
        }

        $this->app->afterResolving(HttpKernel::class, $this->addSecurityHeaders(...));
    }

    /**
     * Globalne middleware nagłówków — także po rozwiązaniu kernela, bo ApplicationBuilder::withMiddleware() ustawia
     * wtedy od nowa listę middleware globalnych.
     */
    private function addSecurityHeaders(HttpKernel $kernel): void
    {
        if ($kernel instanceof Kernel && ! $kernel->hasMiddleware(AddSecurityHeaders::class)) {
            $kernel->pushMiddleware(AddSecurityHeaders::class);
        }
    }

    private function trustProxies(Repository $config): void
    {
        $proxies = array_values(array_filter((array) $config->get(PolygonConfig::TRUSTED_PROXIES, []), is_string(...)));

        if ($proxies !== []) {
            TrustProxies::at($proxies);
        }
    }
}
