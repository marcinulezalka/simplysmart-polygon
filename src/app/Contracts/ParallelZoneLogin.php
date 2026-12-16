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

namespace Simplysmart\Polygon\Contracts;

use Illuminate\Contracts\Auth\Authenticatable;
use Simplysmart\Polygon\Zones\ZoneDefinition;

/**
 * Czyta konto zalogowane w osobnej, równoległej sesji innej strefy (np. akcja w strefie A dostępna tylko kontu
 * zalogowanemu równolegle w strefie B) — bez dotykania sesji bieżącego żądania: każda strefa ma własny magazyn sesji
 * (Zones\ZoneSessionManager) i guard żądania czyta tylko z magazynu swojej strefy, więc zwykłe
 * `Auth::guard($innaStrefa)->user()` zawsze zwróci null poza tamtą strefą.
 */
interface ParallelZoneLogin
{
    /**
     * Konto zalogowane w ciasteczku sesji podanej strefy (niezależnie od strefy bieżącego żądania); null — brak albo
     * ciasteczko nie wskazuje aktywnej sesji.
     */
    public function user(ZoneDefinition $zone): ?Authenticatable;
}
