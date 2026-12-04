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
use Illuminate\Http\Request;
use Simplysmart\Polygon\Security\Honeypot\IpBans;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;

/**
 * Globalny middleware (dodawany przez SecurityServiceProvider, gdy pułapki na boty są włączone): zbanowany adres dostaje
 * 403 (z maskowaniem błędów: 404) na każdym adresie, zanim powstanie sesja.
 */
final readonly class BlockBannedIps
{
    public function __construct(
        private IpBans $bans,
    ) {}

    /**
     * @param Closure(Request): Response $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        if ($this->bans->isBanned((string) $request->ip())) {
            throw new AccessDeniedHttpException();
        }

        return $next($request);
    }
}
