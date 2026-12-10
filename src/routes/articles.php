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
use Simplysmart\Polygon\Http\Controllers\Articles\ListArticlesController;
use Simplysmart\Polygon\Http\Controllers\Articles\ShowArticleController;
use Simplysmart\Polygon\Http\Middleware\RequirePublicSite;

/*
 * Artykuły (`/artykuly/<tytuł>`): strony publiczne poza strefami, dostępne dla każdego — bez logowania, sesji
 * i ciasteczek, więc trasa celowo nie ma grupy middleware `web` — tylko Http\Middleware\RequirePublicSite (artykuły
 * są częścią publicznej witryny simplysmart.pl, na innych wdrożeniach 404). Artykuły rejestrują paczki
 * (Articles\ArticleRegistry, docs/artykuly.md).
 */
Route::middleware(RequirePublicSite::class)->group(static function (): void {
    Route::get('artykuly', [ListArticlesController::class, 'index'])->name(ListArticlesController::INDEX_ROUTE);
    Route::get('artykuly/kategoria/{category}', [ListArticlesController::class, 'category'])
        ->where('category', '[a-z0-9]+(?:-[a-z0-9]+)*')
        ->name(ListArticlesController::CATEGORY_ROUTE);
    Route::get('artykuly/archiwum/{year}/{month?}', [ListArticlesController::class, 'archive'])
        ->where(['year' => '20[0-9]{2}', 'month' => '0?[1-9]|1[0-2]'])
        ->name(ListArticlesController::ARCHIVE_ROUTE);
    Route::get('artykuly/{article}', ShowArticleController::class)
        ->where('article', '[a-z0-9]+(?:-[a-z0-9]+)*')
        ->name(ShowArticleController::ROUTE);
});
