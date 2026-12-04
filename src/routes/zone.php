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
use Simplysmart\Polygon\Http\Controllers\Panel\DashboardController;
use Simplysmart\Polygon\Panel\PanelNavigation;

/*
 * Panel zarządzania strefy `polygon` (poziom Authenticated, docs/panel.md): ścieżki względne i krótkie nazwy — prefiks
 * `polygon.` daje mechanizm stref. Sekcja z uprawnieniem dostaje middleware Zones\ZonePermission::middleware(), a nawigacja
 * pokazuje ją tylko kontom, które mogą ją otworzyć (Panel\PanelNavigation).
 */
Route::get('dashboard', DashboardController::class)->name(PanelNavigation::DASHBOARD);
