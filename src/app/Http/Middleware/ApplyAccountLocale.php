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

use Carbon\Carbon;
use Carbon\CarbonImmutable;
use Closure;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Http\Request;
use Simplysmart\Polygon\Contracts\CurrentAccount;
use Simplysmart\Polygon\Models\ZoneAccount;
use Simplysmart\Polygon\Profile\AccountLocale;
use Symfony\Component\HttpFoundation\Response;

/**
 * Język interfejsu zalogowanego konta (Profile\AccountLocale, wybór na profilu) dla ekranów po zalogowaniu (AccessTier::Authenticated):
 * teksty, daty Carbon i maile wysyłane w tym żądaniu. Konto bez wyboru — domyślny język aplikacji.
 */
final readonly class ApplyAccountLocale
{
    public function __construct(
        private CurrentAccount $account,
        private AccountLocale $locale,
        private Application $app,
    ) {}

    /**
     * @param Closure(Request): Response $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $account = $this->account->get();
        $locale = $account instanceof ZoneAccount ? $this->locale->of($account) : null;

        if ($locale !== null && $locale !== $this->app->getLocale()) {
            $this->app->setLocale($locale);
            Carbon::setLocale($locale);
            CarbonImmutable::setLocale($locale);
        }

        return $next($request);
    }
}
