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
use Simplysmart\Polygon\EventLog\EventLog;

/**
 * Indeks dziennika zdarzeń kont po chwili zdarzenia — lista wszystkich zdarzeń w panelu (od najnowszych, z zakresem dat)
 * bez przeglądania całej tabeli.
 */
return new class extends Migration {
    public function up(): void
    {
        Schema::table(EventLog::TABLE, static function (Blueprint $table): void {
            $table->index([EventLog::CREATED_AT], EventLog::TABLE . '_created_at_index');
        });
    }

    public function down(): void
    {
        Schema::table(EventLog::TABLE, static function (Blueprint $table): void {
            $table->dropIndex(EventLog::TABLE . '_created_at_index');
        });
    }
};
