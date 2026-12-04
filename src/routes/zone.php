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
use Simplysmart\Polygon\Enums\LegalDocumentType;
use Simplysmart\Polygon\Http\Controllers\Panel\DashboardController;
use Simplysmart\Polygon\Http\Controllers\Panel\DictionaryActionController;
use Simplysmart\Polygon\Http\Controllers\Panel\DictionaryController;
use Simplysmart\Polygon\Http\Controllers\Panel\DictionaryUpdateController;
use Simplysmart\Polygon\Http\Controllers\Panel\LegalDocumentController;
use Simplysmart\Polygon\Panel\DictionaryTab;
use Simplysmart\Polygon\Panel\PanelNavigation;
use Simplysmart\Polygon\Zones\PolygonPermission;
use Simplysmart\Polygon\Zones\ZonePermission;

/*
 * Panel zarządzania strefy `polygon` (poziom Authenticated, docs/panel.md): ścieżki względne i krótkie nazwy — prefiks
 * `polygon.` daje mechanizm stref. Sekcja z uprawnieniem dostaje middleware Zones\ZonePermission::middleware(), a nawigacja
 * pokazuje ją tylko kontom, które mogą ją otworzyć (Panel\PanelNavigation).
 */
Route::get('dashboard', DashboardController::class)->name(PanelNavigation::DASHBOARD);

$documents = array_column(LegalDocumentType::cases(), 'value');

Route::get('settings/legal/{document?}', [LegalDocumentController::class, 'index'])->whereIn('document', $documents)->middleware(ZonePermission::middleware(PolygonPermission::SettingsView))->name(LegalDocumentController::INDEX);
Route::middleware([ZonePermission::middleware(PolygonPermission::SettingsManage), 'throttle:60,1'])->group(static function () use ($documents): void {
    Route::put('settings/legal/{document}', [LegalDocumentController::class, 'update'])->whereIn('document', $documents)->name('legal-documents.update');
    Route::post('settings/legal/{document}/publish', [LegalDocumentController::class, 'publish'])->whereIn('document', $documents)->name('legal-documents.publish');
});

Route::get('settings/dictionary-updates', [DictionaryUpdateController::class, 'index'])->middleware(ZonePermission::middleware(PolygonPermission::DictionariesView))->name(DictionaryUpdateController::INDEX);
Route::middleware([ZonePermission::middleware(PolygonPermission::DictionariesManage), 'throttle:60,1'])->group(static function (): void {
    Route::post('settings/dictionary-updates/{dictionaryRequest}/approve', [DictionaryUpdateController::class, 'approve'])->name('dictionary-updates.approve');
    Route::post('settings/dictionary-updates/{dictionaryRequest}/reject', [DictionaryUpdateController::class, 'reject'])->name('dictionary-updates.reject');
});

Route::get('settings/dictionaries/{tab?}', DictionaryController::class)->whereIn('tab', array_column(DictionaryTab::cases(), 'value'))->middleware(ZonePermission::middleware(PolygonPermission::DictionariesView))->name(DictionaryController::INDEX);
Route::middleware([ZonePermission::middleware(PolygonPermission::DictionariesManage), 'throttle:60,1'])->prefix('settings/dictionaries')->name('dictionaries.')->group(static function (): void {
    Route::post('entries/{dictionary}/{code}/toggle', [DictionaryActionController::class, 'toggle'])->whereIn('dictionary', ['countries', 'languages', 'currencies'])->name('toggle');
    Route::post('exchange-rates', [DictionaryActionController::class, 'addRate'])->name('exchange-rates.store');
    Route::post('exchange-rates/sync', [DictionaryActionController::class, 'syncRates'])->middleware('throttle:6,1')->name('exchange-rates.sync');
    Route::delete('exchange-rates/{rate}', [DictionaryActionController::class, 'removeRate'])->name('exchange-rates.destroy');
    Route::post('holidays', [DictionaryActionController::class, 'addHoliday'])->name('holidays.store');
    Route::post('holidays/sync', [DictionaryActionController::class, 'syncHolidays'])->middleware('throttle:6,1')->name('holidays.sync');
    Route::delete('holidays/{country}/{holiday}', [DictionaryActionController::class, 'removeHoliday'])->where('country', '[A-Za-z]{2}')->name('holidays.destroy');
    Route::post('tax-rates', [DictionaryActionController::class, 'addTaxRate'])->name('tax-rates.store');
    Route::put('tax-rates/{country}/{rate}', [DictionaryActionController::class, 'endTaxRate'])->where('country', '[A-Za-z]{2}')->name('tax-rates.end');
});
