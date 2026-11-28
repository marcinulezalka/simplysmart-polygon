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

namespace Simplysmart\Polygon\Tests\Integration\Database;

use Illuminate\Database\Migrations\Migration;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Simplysmart\Polygon\EventLog\EventLog;
use Tests\TestCase;

/**
 * Migracja dziennika zdarzeń konta (`2026_11_19_000000_create_account_events_table`): indeks aktora dostają tylko
 * tabele historii bieżącej bazy — tabela `*_history` innego schematu widocznego dla połączenia (na MySQL: innej bazy
 * tego samego użytkownika) zostaje bez zmian i nie przerywa migracji.
 */
class AccountEventsMigrationTest extends TestCase
{
    use RefreshDatabase;

    private const string MIGRATION = '/src/database/migrations/2026_11_19_000000_create_account_events_table.php';

    public function test_the_actor_index_skips_history_tables_of_another_schema(): void
    {
        DB::statement('create temp table stray_history (id integer primary key, actor_zone varchar(64), actor_id integer)');
        Schema::drop(EventLog::TABLE);

        $migration = require dirname(__DIR__, 3) . self::MIGRATION;
        $this->assertInstanceOf(Migration::class, $migration);
        $this->assertTrue(method_exists($migration, 'up'));
        $migration->up();

        $this->assertTrue(Schema::hasTable(EventLog::TABLE));
        $this->assertSame([], DB::select("select name from pragma_index_list('stray_history')"));
    }
}
