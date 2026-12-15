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
use Simplysmart\Polygon\Database\Columns;
use Simplysmart\Polygon\Database\History;
use Simplysmart\Polygon\Database\IdSlots;
use Simplysmart\Polygon\Models\DictionarySync;

/**
 * Przebiegi synchronizacji słowników (Models\DictionarySync): słownik po kluczu, inicjator (strefa i konto bez klucza
 * obcego — strefy mają osobne tabele kont), znacznik przebiegu, stan, źródło (opcjonalne — słownik z więcej niż
 * jednym źródłem, np. ICD-10: `api`/`file`), wynik albo błąd i czas trwania.
 */
return new class extends Migration {
    public function up(): void
    {
        Schema::create(DictionarySync::TABLE, static function (Blueprint $table): void {
            Columns::base($table);
            $table->string(DictionarySync::DICTIONARY, 64);
            $table->string(DictionarySync::TRIGGER, 16);
            $table->string(DictionarySync::ZONE, 64)->nullable();
            $table->unsignedBigInteger(DictionarySync::ACCOUNT_ID)->nullable();
            $table->string(DictionarySync::SYNC_TOKEN, 64)->unique();
            $table->string(DictionarySync::SOURCE, 16)->nullable();
            $table->json(DictionarySync::RESULT)->nullable();
            $table->text(DictionarySync::ERROR)->nullable();
            $table->timestamp(DictionarySync::STARTED_AT)->nullable();
            $table->timestamp(DictionarySync::FINISHED_AT)->nullable();
            $table->unsignedInteger(DictionarySync::DURATION_MS)->nullable();
            Columns::closing($table);
            $table->index([DictionarySync::DICTIONARY, 'status']);
        });

        app(History::class)->create(DictionarySync::TABLE);
        app(IdSlots::class)->reserve(DictionarySync::TABLE);
    }

    public function down(): void
    {
        app(History::class)->drop(DictionarySync::TABLE);
        Schema::dropIfExists(DictionarySync::TABLE);
    }
};
