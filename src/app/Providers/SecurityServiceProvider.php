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

use Illuminate\Cache\RateLimiter;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Contracts\Config\Repository;
use Illuminate\Contracts\Debug\ExceptionHandler;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Contracts\Foundation\CachesRoutes;
use Illuminate\Contracts\Http\Kernel as HttpKernel;
use Illuminate\Foundation\Exceptions\Handler;
use Illuminate\Foundation\Http\Kernel;
use Illuminate\Http\Middleware\TrustProxies;
use Illuminate\Http\Request;
use Illuminate\Support\ServiceProvider;
use Simplysmart\Polygon\Console\Commands\GenerateHmacKeyCommand;
use Simplysmart\Polygon\Console\Commands\UnbanIpCommand;
use Simplysmart\Polygon\Contracts\HostResolver;
use Simplysmart\Polygon\Http\HoneypotRoutes;
use Simplysmart\Polygon\Http\Middleware\AddSecurityHeaders;
use Simplysmart\Polygon\Http\Middleware\BlockBannedIps;
use Simplysmart\Polygon\Security\ErrorMasker;
use Simplysmart\Polygon\Security\HmacKey;
use Simplysmart\Polygon\Security\SystemHostResolver;
use Simplysmart\Polygon\Support\PolygonConfig;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Throwable;

/**
 * Bezpieczeństwo aplikacji (docs/strefy.md → „Bezpieczeństwo żądań”): klucz HMAC paczki (Security\HmacKey), resolver hostów
 * (Security\PublicHost), globalne nagłówki bezpieczeństwa (Http\Middleware\AddSecurityHeaders), zaufane proxy
 * z `polygon.security.trusted_proxies` (stockowe TrustProxies frameworka, bez zmian w bootstrap/app.php), maskowanie
 * błędów jako 404 (Security\ErrorMasker) i pułapki na boty z banem IP (`polygon.honeypot`, Security\Honeypot).
 */
final class SecurityServiceProvider extends ServiceProvider
{
    private const string ANY_PROXY = '*';

    private const string LOG_FILE = 'logs/honeypot.log';

    private const int LOG_DAYS = 30;

    public function register(): void
    {
        $this->app->singleton(HmacKey::class, static fn(Application $app): HmacKey => HmacKey::fromConfig($app->make(Repository::class)));
        $this->app->bind(HostResolver::class, SystemHostResolver::class);
        $this->app->bind(ErrorMasker::class, static fn(Application $app): ErrorMasker => new ErrorMasker($app->make(Repository::class), $app->environment('production') === true));
    }

    public function boot(Repository $config, RateLimiter $limiter): void
    {
        $this->trustProxies($config);
        $this->callAfterResolving(ExceptionHandler::class, $this->maskErrors(...));

        $honeypot = $config->get(PolygonConfig::HONEYPOT_ROUTES) === true || $config->get(PolygonConfig::HONEYPOT_FORMS) === true;

        if ($this->app->resolved(HttpKernel::class)) {
            $this->addMiddleware($this->app->make(HttpKernel::class), $honeypot);
        }

        $this->app->afterResolving(HttpKernel::class, fn(HttpKernel $kernel) => $this->addMiddleware($kernel, $honeypot));

        $this->registerHoneypot($config, $limiter);

        if ($this->app->runningInConsole()) {
            $this->commands([UnbanIpCommand::class, GenerateHmacKeyCommand::class]);
        }
    }

    /**
     * Globalne middleware nagłówków i banów IP — także po rozwiązaniu kernela, bo ApplicationBuilder::withMiddleware()
     * ustawia wtedy od nowa listę middleware globalnych. Bany są pierwsze: zbanowany adres nie dostaje nawet sesji.
     */
    private function addMiddleware(HttpKernel $kernel, bool $honeypot): void
    {
        if (! $kernel instanceof Kernel) {
            return;
        }

        if (! $kernel->hasMiddleware(AddSecurityHeaders::class)) {
            $kernel->pushMiddleware(AddSecurityHeaders::class);
        }

        if ($honeypot && ! $kernel->hasMiddleware(BlockBannedIps::class)) {
            $kernel->prependMiddleware(BlockBannedIps::class);
        }
    }

    /**
     * Lista proxy z `*` oznacza każde proxy (TrustProxies rozpoznaje je tylko jako napis, nie element listy).
     */
    private function trustProxies(Repository $config): void
    {
        $proxies = array_values(array_filter((array) $config->get(PolygonConfig::TRUSTED_PROXIES, []), is_string(...)));

        if ($proxies !== []) {
            TrustProxies::at(in_array(self::ANY_PROXY, $proxies, true) ? self::ANY_PROXY : $proxies);
        }
    }

    /**
     * Maskowanie błędów: odpowiedź o maskowanym statusie zastępuje zwykła strona 404 (callback respondUsing() handlera;
     * aplikacja, która ustawi własny, wyłącza maskowanie paczki).
     */
    private function maskErrors(ExceptionHandler $handler): void
    {
        if (! $handler instanceof Handler) {
            return;
        }

        $handler->respondUsing(function (Response $response, Throwable $exception, Request $request) use ($handler): Response {
            if (! $this->app->make(ErrorMasker::class)->masks($response->getStatusCode())) {
                return $response;
            }

            return $handler->render($request, new NotFoundHttpException(previous: $exception));
        });
    }

    /**
     * Pułapki na boty: limit tras pułapek per IP i domyślny kanał dziennika, a przy `routes` trasy pułapek po wszystkich
     * providerach (prawdziwa trasa o tym samym adresie wygrywa; przy cache tras są już w cache).
     */
    private function registerHoneypot(Repository $config, RateLimiter $limiter): void
    {
        $perMinute = $config->get(PolygonConfig::HONEYPOT_THROTTLE);
        $limiter->for(HoneypotRoutes::THROTTLE, static fn(Request $request): Limit => Limit::perMinute(is_numeric($perMinute) ? (int) $perMinute : 60)->by((string) $request->ip()));

        $channel = $config->get(PolygonConfig::HONEYPOT_LOG_CHANNEL);

        if (is_string($channel) && $channel !== '' && ! $config->has('logging.channels.' . $channel)) {
            $config->set('logging.channels.' . $channel, [
                'driver' => 'daily',
                'path' => $this->app->storagePath(self::LOG_FILE),
                'level' => 'info',
                'days' => self::LOG_DAYS,
                'replace_placeholders' => true,
            ]);
        }

        if ($config->get(PolygonConfig::HONEYPOT_ROUTES) === true) {
            $this->app->booted(function (): void {
                if (! ($this->app instanceof CachesRoutes && $this->app->routesAreCached())) {
                    $this->app->make(HoneypotRoutes::class)->register();
                }
            });
        }
    }
}
