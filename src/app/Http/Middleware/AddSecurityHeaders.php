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
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Nagłówki bezpieczeństwa każdej odpowiedzi aplikacji (middleware globalne, Providers\SecurityServiceProvider):
 * strony tylko w ramkach tej samej witryny (`X-Frame-Options`, CSP `frame-ancestors` — ochrona przed clickjackingiem
 * ekranów PIN-u i danych), bez zgadywania typu treści (`nosniff`), adres strony nie wychodzi do innych witryn
 * (`Referrer-Policy: same-origin` — ścieżki z kluczem strefy i tokenami), kamera tylko własnego pochodzenia (skaner
 * dokumentów stacji, Scanner\ScannerAccess), bez mikrofonu i lokalizacji, a po HTTPS poza środowiskiem `local` —
 * HSTS (rok, bez subdomen). Nagłówka ustawionego już przez odpowiedź nie nadpisuje (docs/strefy.md →
 * „Bezpieczeństwo żądań”).
 */
final readonly class AddSecurityHeaders
{
    public const string HSTS = 'Strict-Transport-Security';

    public const string HSTS_VALUE = 'max-age=31536000';

    /** Środowisko bez HSTS: lokalne certyfikaty (mkcert) i domeny `.local` nie powinny zostać w przeglądarce na rok. */
    public const string LOCAL_ENVIRONMENT = 'local';

    /**
     * @var array<string, string>
     */
    public const array HEADERS = [
        'X-Frame-Options' => 'SAMEORIGIN',
        'Content-Security-Policy' => "frame-ancestors 'self'",
        'X-Content-Type-Options' => 'nosniff',
        'Referrer-Policy' => 'same-origin',
        'Permissions-Policy' => 'camera=(self), microphone=(), geolocation=()',
    ];

    public function __construct(
        private Application $app,
    ) {}

    /**
     * @param Closure(Request): Response $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        foreach (self::HEADERS as $name => $value) {
            if (! $response->headers->has($name)) {
                $response->headers->set($name, $value);
            }
        }

        if ($request->isSecure() && ! $this->app->environment(self::LOCAL_ENVIRONMENT) && ! $response->headers->has(self::HSTS)) {
            $response->headers->set(self::HSTS, self::HSTS_VALUE);
        }

        return $response;
    }
}
