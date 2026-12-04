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

use App\Http\Controllers\PrelaunchController;
use Illuminate\Support\Facades\Route;

Route::get('/', [PrelaunchController::class, 'show'])->name('prelaunch');

Route::post('/prelaunch', [PrelaunchController::class, 'store'])
    ->middleware('throttle:5,1')
    ->name('prelaunch.store');
