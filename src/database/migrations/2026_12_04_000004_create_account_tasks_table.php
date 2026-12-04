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
use Simplysmart\Polygon\Models\AccountTask;

/**
 * Zadania konta (`account_tasks`, docs/baza-danych.md): osobista lista TODO konta strefy (`zone` + `account_id` z tabeli
 * kont tej strefy) z kolejnym numerem zgłoszenia (`issue`, unikalny w koncie i niepowtarzany po usunięciu), stanem
 * (`status`, Enums\TaskStatus), opcjonalnym tytułem, opisem, terminem i linkami do commitów (`json_commits`).
 */
return new class extends Migration {
    public function up(): void
    {
        Schema::create(AccountTask::TABLE, static function (Blueprint $table): void {
            Columns::base($table);
            $table->string(AccountTask::ZONE, 64);
            $table->unsignedBigInteger(AccountTask::ACCOUNT_ID);
            $table->unsignedInteger(AccountTask::ISSUE);
            $table->string(AccountTask::TITLE)->nullable();
            $table->text(AccountTask::DESCRIPTION)->nullable();
            $table->date(AccountTask::DUE_ON)->nullable();
            $table->timestamp(AccountTask::COMPLETED_AT)->nullable();
            $table->json(AccountTask::COMMITS)->nullable();
            Columns::closing($table);
            $table->unique([AccountTask::ZONE, AccountTask::ACCOUNT_ID, AccountTask::ISSUE]);
            $table->index([AccountTask::ZONE, AccountTask::ACCOUNT_ID, ColumnNames::STATUS]);
        });

        app(History::class)->create(AccountTask::TABLE);
        app(IdSlots::class)->reserve(AccountTask::TABLE);
    }

    public function down(): void
    {
        if (Schema::hasTable(AccountTask::TABLE)) {
            app(History::class)->drop(AccountTask::TABLE);
        }

        Schema::dropIfExists(AccountTask::TABLE);
    }
};
