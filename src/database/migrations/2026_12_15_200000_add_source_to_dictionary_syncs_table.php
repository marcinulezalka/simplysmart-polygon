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
use Simplysmart\Polygon\Database\History;
use Simplysmart\Polygon\Models\DictionarySync;

/**
 * Kolumna `source` trafiła do migracji tworzącej `dictionary_syncs` już po jej wdrożeniu — środowiska, które
 * uruchomiły starszą wersję tamtej migracji, nie mają tej kolumny mimo nowszego kodu. `hasColumn` chroni świeże
 * instalacje, gdzie kolumna powstaje od razu przy tworzeniu tabeli.
 */
return new class extends Migration {
    public function up(): void
    {
        if (Schema::hasColumn(DictionarySync::TABLE, DictionarySync::SOURCE)) {
            return;
        }

        Schema::table(DictionarySync::TABLE, static function (Blueprint $table): void {
            $table->string(DictionarySync::SOURCE, 16)->nullable()->after(DictionarySync::SYNC_TOKEN);
        });

        app(History::class)->sync(DictionarySync::TABLE);
    }

    public function down(): void
    {
        if (! Schema::hasColumn(DictionarySync::TABLE, DictionarySync::SOURCE)) {
            return;
        }

        Schema::table(DictionarySync::TABLE, static function (Blueprint $table): void {
            $table->dropColumn(DictionarySync::SOURCE);
        });

        app(History::class)->sync(DictionarySync::TABLE);
    }
};
