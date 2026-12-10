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
use Simplysmart\Polygon\Http\Controllers\FlagController;
use Simplysmart\Polygon\Http\Controllers\Legal\ShowLegalDocumentController as ShowPublishedDocumentController;
use Simplysmart\Polygon\Http\Controllers\Prelaunch\RecordConsentController;
use Simplysmart\Polygon\Http\Controllers\Prelaunch\ShowLegalDocumentController;
use Simplysmart\Polygon\Http\Controllers\Prelaunch\ShowPrelaunchController;
use Simplysmart\Polygon\Http\Controllers\Prelaunch\SignUpForPrelaunchController;
use Simplysmart\Polygon\Http\Middleware\RequirePublicSite;
use Simplysmart\Polygon\Prelaunch\LegalDocument;
use Simplysmart\Polygon\View\FlagIcons;

/*
 * Wejście do strefy (`/polygon`): publiczna strona startowa Polygon przed premierą — każdy (AccessTier::Public,
 * docs/strefy.md); bez publicznej witryny (`POLYGON_PUBLIC_SITE`, tylko simplysmart.pl) — logowanie panelu.
 */
Route::get('/', ShowPrelaunchController::class)->name('home');

/*
 * Zapis z formularza strony startowej (fetch JS, odpowiedź JSON); limit na spam z jednego adresu IP. Ten zapis,
 * polityki strony startowej i artykuły (`articles.php`) — tylko z publiczną witryną (Http\Middleware\RequirePublicSite).
 */
Route::post('zapisz-sie', SignUpForPrelaunchController::class)->middleware([RequirePublicSite::class, 'throttle:5,1'])->name('prelaunch.sign-up');

/*
 * Zapis decyzji z paska zgody na cookies w rejestrze (Consent\ConsentRegistry; fetch JS, odpowiedź JSON, bez IP).
 */
Route::post('zgoda-cookies', RecordConsentController::class)->middleware('throttle:20,1')->name('consent.record');

/*
 * Polityka prywatności i polityka cookies strony startowej (Prelaunch\LegalDocument), linkowane ze stopki, paska zgody
 * i formularza zapisu.
 */
Route::middleware(RequirePublicSite::class)->group(static function (): void {
    Route::get('polityka-prywatnosci', ShowLegalDocumentController::class)->defaults('document', LegalDocument::Privacy->value)->name('privacy');
    Route::get('polityka-cookies', ShowLegalDocumentController::class)->defaults('document', LegalDocument::Cookies->value)->name('cookies');
});

/*
 * Opublikowane wersje dokumentów prawnych w wersjach (panel → „Dokumenty prawne”): bieżąca albo wskazana wersja,
 * publicznie, do linkowania z kart logowania i stopek stref.
 */
Route::get('dokumenty/{document}/{version?}', ShowPublishedDocumentController::class)
    ->whereIn('document', array_map(static fn(LegalDocumentType $type): string => $type->value, LegalDocumentType::cases()))
    ->whereNumber('version')
    ->name(ShowPublishedDocumentController::ROUTE);

/*
 * Flagi krajów i języków (SVG z paczki, View\FlagIcons) dla `<x-polygon::flag>`; publicznie, z długim cache.
 */
Route::get('flagi/{flag}.svg', FlagController::class)->where('flag', FlagIcons::PATTERN)->name(FlagController::ROUTE);
