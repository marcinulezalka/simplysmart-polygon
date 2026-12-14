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

namespace Simplysmart\Polygon\Tests\Fixtures\Database;

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Simplysmart\Polygon\Database\ColumnNames;
use Simplysmart\Polygon\Database\Columns;
use Simplysmart\Polygon\Models\DataModel;

/**
 * Słownik testowy wspólnego silnika synchronizacji (`sync_items`): kod (klucz unikalności), nazwa i opis oraz
 * znacznik przebiegu; tabelę zakłada createTable() w teście.
 *
 * @property string $code
 * @property string|null $description
 * @property string|null $last_sync_token
 */
final class SyncItem extends DataModel
{
    public const string TABLE = 'sync_items';

    protected $table = self::TABLE;

    public static function createTable(): void
    {
        Schema::create(self::TABLE, static function (Blueprint $table): void {
            Columns::base($table);
            $table->string('code', 20)->unique();
            $table->string('description')->nullable();
            $table->string(ColumnNames::LAST_SYNC_TOKEN, 64)->nullable();
            Columns::closing($table);
        });
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['code' => 'string', 'description' => 'string', ColumnNames::LAST_SYNC_TOKEN => 'string'];
    }
}
