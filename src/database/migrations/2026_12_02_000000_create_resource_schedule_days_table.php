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
use Simplysmart\Polygon\Models\ResourceSchedule;
use Simplysmart\Polygon\Models\ResourceScheduleDay;

/**
 * Długość slotu bloku grafiku w jednym dniu (`resource_schedule_days`, docs/baza-danych.md §18): nadpisuje
 * `resource_schedules.slot_minutes` tylko w dniu `day` (jeden wpis na blok i dzień) — zapis Calendar\QueueRetiming,
 * który przelicza też godziny rezerwacji kolejki. Usunięcie bloku grafiku usuwa jego dni.
 */
return new class extends Migration {
    public function up(): void
    {
        Schema::create(ResourceScheduleDay::TABLE, static function (Blueprint $table): void {
            Columns::base($table);
            $table->foreignId(ResourceSchedule::FOREIGN_KEY)->constrained(ResourceSchedule::TABLE)->cascadeOnDelete();
            $table->date(ResourceScheduleDay::DAY);
            $table->unsignedSmallInteger(ResourceScheduleDay::SLOT_MINUTES);
            Columns::closing($table);
            $table->unique([ResourceSchedule::FOREIGN_KEY, ResourceScheduleDay::DAY]);
        });

        app(History::class)->create(ResourceScheduleDay::TABLE);
        app(IdSlots::class)->reserve(ResourceScheduleDay::TABLE);
    }

    public function down(): void
    {
        if (Schema::hasTable(ResourceScheduleDay::TABLE)) {
            app(History::class)->drop(ResourceScheduleDay::TABLE);
        }

        Schema::dropIfExists(ResourceScheduleDay::TABLE);
    }
};
