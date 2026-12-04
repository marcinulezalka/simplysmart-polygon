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

namespace Simplysmart\Polygon\Http\Controllers;

use Illuminate\Contracts\View\Factory as ViewFactory;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Simplysmart\Polygon\Security\Honeypot\HoneypotTracker;
use Simplysmart\Polygon\Security\Honeypot\HoneypotTrap;

/**
 * Fałszywe logowanie pod adresami pułapek (Http\HoneypotRoutes): wygląda jak logowanie strefy w M3, odsyła formularz
 * na ten sam adres i zawsze „nie udaje się”. Działa bez sesji i ciasteczek; każde wejście zapisuje HoneypotTracker.
 */
final readonly class HoneypotController
{
    private const int EMAIL_LENGTH = 255;

    public function __construct(
        private HoneypotTracker $tracker,
        private ViewFactory $views,
    ) {}

    public function show(Request $request): View
    {
        $this->tracker->record($request, HoneypotTrap::RouteVisit);

        return $this->views->make('polygon::honeypot.login', ['failed' => false, 'email' => null]);
    }

    public function trap(Request $request): View
    {
        $this->tracker->record($request, HoneypotTrap::RouteSubmit);
        $email = $request->input('email');

        return $this->views->make('polygon::honeypot.login', [
            'failed' => true,
            'email' => is_string($email) ? mb_substr($email, 0, self::EMAIL_LENGTH) : null,
        ]);
    }
}
