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

use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;
use Simplysmart\Polygon\Contracts\ParallelZoneLogin;
use Simplysmart\Polygon\Contracts\ZoneRegistry;

// Contracts\ParallelZoneLogin odczytuje sesję strefy alpha z poziomu strefy beta (tests/Integration/Zones/ParallelZoneLoginTest).
Route::get('parallel-alpha', fn(ParallelZoneLogin $login, ZoneRegistry $zones): array => [
    'id' => $login->user($zones->get('alpha'))?->getAuthIdentifier(),
    'beta_guest' => Auth::guard('beta')->guest(),
])->name('parallel-alpha');
