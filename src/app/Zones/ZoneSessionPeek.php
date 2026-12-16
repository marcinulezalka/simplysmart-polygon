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

namespace Simplysmart\Polygon\Zones;

use Illuminate\Auth\AuthManager;
use Illuminate\Auth\SessionGuard;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Contracts\Config\Repository;
use Illuminate\Http\Request;
use Simplysmart\Polygon\Contracts\ParallelZoneLogin;

/**
 * ParallelZoneLogin przez ciasteczko sesji innej strefy (docs/strefy.md „Sesja strefy”): magazyn tej strefy dostaje
 * tymczasowo config sesji strefy i staje się bieżącym w ZoneSessionManager — identycznie jak ZoneSessionConfigurator
 * przy wejściu w strefę — ale bez podstawienia pod singleton `session.store`, więc guard i sesja bieżącego żądania nie
 * widzą zmiany. Odczyt (`SessionGuard::user()`) niczego nie zapisuje; `finally` zawsze przywraca stan sprzed wywołania.
 */
final readonly class ZoneSessionPeek implements ParallelZoneLogin
{
    public function __construct(
        private Request $request,
        private Repository $config,
        private ZoneSessionManager $session,
        private AuthManager $auth,
    ) {}

    public function user(ZoneDefinition $zone): ?Authenticatable
    {
        if (! $zone->requiresLogin()) {
            return null;
        }

        $sessionId = $this->request->cookie($zone->session->cookie);

        if (! is_string($sessionId) || $sessionId === '') {
            return null;
        }

        $previousConfig = (array) $this->config->get('session', []);
        $previousZone = $this->session->currentZone();

        $this->config->set('session', array_replace($previousConfig, $zone->session->toSessionConfig()));
        $this->session->useZone($zone->name);

        try {
            $provider = $this->auth->createUserProvider($zone->provider);

            if ($provider === null) {
                return null;
            }

            $store = $this->session->driver();
            $store->setId($sessionId);
            $store->start();

            return (new SessionGuard($zone->guard, $provider, $store, $this->request))->user();
        } finally {
            $this->config->set('session', $previousConfig);
            $this->session->useZone($previousZone);
        }
    }
}
