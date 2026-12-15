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

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Simplysmart\Polygon\Database\ColumnNames;
use Simplysmart\Polygon\Database\Columns;
use Simplysmart\Polygon\Database\History;
use Simplysmart\Polygon\Database\IdSlots;
use Simplysmart\Polygon\Models\IcdCode;

/**
 * Słownik ICD-10 (Models\IcdCode): system (np. `icd10`), kod i kod nadrzędny, unikalne razem — klasyfikacja
 * z Centrum e-Zdrowia, docs/baza-danych.md §26.
 */
return new class extends Migration {
    public function up(): void
    {
        Schema::create(IcdCode::TABLE, static function (Blueprint $table): void {
            Columns::base($table);
            $table->string(IcdCode::SYSTEM, 8);
            $table->string(IcdCode::CODE, 16);
            $table->string(IcdCode::PARENT_CODE, 16)->nullable();
            $table->string(ColumnNames::LAST_SYNC_TOKEN, 64)->nullable();
            Columns::closing($table);
            $table->unique([IcdCode::SYSTEM, IcdCode::CODE]);
        });

        app(History::class)->create(IcdCode::TABLE);
        app(IdSlots::class)->reserve(IcdCode::TABLE);
    }

    public function down(): void
    {
        app(History::class)->drop(IcdCode::TABLE);
        Schema::dropIfExists(IcdCode::TABLE);
    }
};
