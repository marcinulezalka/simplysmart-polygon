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

use Illuminate\Support\Facades\Route;
use Simplysmart\Polygon\Http\Controllers\Prelaunch\ShowPrelaunchController;
use Simplysmart\Polygon\Http\Controllers\Prelaunch\SignUpForPrelaunchController;

/*
 * Wejście do strefy (`/polygon`): publiczna strona startowa Polygon przed premierą, nie logowanie — każdy
 * (AccessTier::Public, docs/strefy.md).
 */
Route::get('/', ShowPrelaunchController::class)->name('home');

/*
 * Zapis z formularza strony startowej (fetch JS, odpowiedź JSON); limit na spam z jednego adresu IP.
 */
Route::post('zapisz-sie', SignUpForPrelaunchController::class)->middleware('throttle:5,1')->name('prelaunch.sign-up');
