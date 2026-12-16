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
use Simplysmart\Polygon\Models\AccountTask;
use Simplysmart\Polygon\Models\PolygonAccount;

/**
 * Adres bazowego repozytorium zadania (`account_tasks.repository_url`, obok istniejących linków do commitów) i
 * przypisane konta panelu `polygon` (`account_task_assignees`, tabela łącząca, wiele na raz, bez kolumn standardowych).
 */
return new class extends Migration {
    private const string ASSIGNEES_TABLE = 'account_task_assignees';

    public function up(): void
    {
        Schema::table(AccountTask::TABLE, static function (Blueprint $table): void {
            $table->string(AccountTask::REPOSITORY_URL)->nullable()->after(AccountTask::COMMITS);
        });

        app(History::class)->sync(AccountTask::TABLE);

        Schema::create(self::ASSIGNEES_TABLE, static function (Blueprint $table): void {
            $table->id();
            $table->foreignId(AccountTask::FOREIGN_KEY)->constrained(AccountTask::TABLE)->cascadeOnDelete();
            $table->foreignId('polygon_account_id')->constrained(PolygonAccount::TABLE)->cascadeOnDelete();
            $table->timestamps();
            $table->unique([AccountTask::FOREIGN_KEY, 'polygon_account_id']);
        });

        app(History::class)->create(self::ASSIGNEES_TABLE);
    }

    public function down(): void
    {
        $history = app(History::class);
        $history->drop(self::ASSIGNEES_TABLE);
        Schema::dropIfExists(self::ASSIGNEES_TABLE);

        $history->dropTriggers(AccountTask::TABLE);
        Schema::table(AccountTask::TABLE, static function (Blueprint $table): void {
            $table->dropColumn(AccountTask::REPOSITORY_URL);
        });
        $history->sync(AccountTask::TABLE);
    }
};
