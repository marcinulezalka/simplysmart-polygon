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
use Simplysmart\Polygon\Models\Organization;
use Simplysmart\Polygon\Models\WhistleblowerMessage;
use Simplysmart\Polygon\Models\WhistleblowerReport;

/**
 * Zgłoszenia sygnalistów (docs/baza-danych.md §25): rejestr zgłoszeń wewnętrznych organizacji (treści szyfrowane
 * w kolumnach tekstowych, skrót kodu sprawy unikalny) i wiadomości w sprawie. Tabele z historią; rejestr z pulą id.
 */
return new class extends Migration {
    public function up(): void
    {
        Schema::create(WhistleblowerReport::TABLE, static function (Blueprint $table): void {
            Columns::base($table);
            $table->foreignId(Organization::FOREIGN_KEY)->constrained(Organization::TABLE)->restrictOnDelete();
            $table->char(WhistleblowerReport::CASE_CODE_HASH, 64)->unique();
            $table->string(WhistleblowerReport::CATEGORY, 32);
            $table->text(WhistleblowerReport::DESCRIPTION);
            $table->text(WhistleblowerReport::REPORTER_NAME)->nullable();
            $table->text(WhistleblowerReport::REPORTER_CONTACT)->nullable();
            $table->text(WhistleblowerReport::CONCERNED_PERSON)->nullable();
            $table->text(WhistleblowerReport::FOLLOW_UP)->nullable();
            $table->text(WhistleblowerReport::FEEDBACK)->nullable();
            $table->timestamp(WhistleblowerReport::RECEIVED_AT);
            $table->timestamp(WhistleblowerReport::ACKNOWLEDGE_DUE_AT);
            $table->timestamp(WhistleblowerReport::FEEDBACK_DUE_AT);
            $table->timestamp(WhistleblowerReport::ACKNOWLEDGED_AT)->nullable();
            $table->timestamp(WhistleblowerReport::CLOSED_AT)->nullable();
            $table->date(WhistleblowerReport::RETAIN_UNTIL)->nullable()->index();
            Columns::closing($table);
        });

        Schema::create(WhistleblowerMessage::TABLE, static function (Blueprint $table): void {
            $table->id();
            $table->foreignId(WhistleblowerReport::FOREIGN_KEY)->constrained(WhistleblowerReport::TABLE)->cascadeOnDelete();
            $table->boolean(WhistleblowerMessage::FROM_REPORTER);
            $table->text(WhistleblowerMessage::BODY);
            $table->timestamps();
        });

        $history = app(History::class);
        $history->create(WhistleblowerReport::TABLE);
        app(IdSlots::class)->reserve(WhistleblowerReport::TABLE);
        $history->create(WhistleblowerMessage::TABLE);
    }

    public function down(): void
    {
        $history = app(History::class);
        foreach ([WhistleblowerMessage::TABLE, WhistleblowerReport::TABLE] as $table) {
            if (Schema::hasTable($table)) {
                $history->drop($table);
            }
            Schema::dropIfExists($table);
        }
    }
};
