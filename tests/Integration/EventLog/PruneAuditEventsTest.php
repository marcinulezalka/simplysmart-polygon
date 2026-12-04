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

namespace Simplysmart\Polygon\Tests\Integration\EventLog;

use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Simplysmart\Polygon\EventLog\EventLog;
use Simplysmart\Polygon\Tests\Integration\Zones\ZoneTestCase;

/**
 * `polygon:audit:prune`: usuwa wpisy dziennika zdarzeń kont starsze niż `polygon.event_log.retention_days`, przy 0
 * niczego; zaplanowana codziennie.
 */
class PruneAuditEventsTest extends ZoneTestCase
{
    public function test_entries_older_than_the_retention_are_deleted(): void
    {
        config(['polygon.event_log.retention_days' => 30]);
        $this->entry(now()->subDays(31)->toDateTimeString());
        $this->entry(now()->subDays(29)->toDateTimeString());

        $this->assertSame(0, Artisan::call('polygon:audit:prune'));
        $this->assertSame(1, DB::table(EventLog::TABLE)->count());

        config(['polygon.event_log.retention_days' => 0]);
        $this->entry(now()->subYears(5)->toDateTimeString());
        $this->assertSame(0, Artisan::call('polygon:audit:prune'));
        $this->assertSame(2, DB::table(EventLog::TABLE)->count());
    }

    public function test_the_command_is_scheduled_daily(): void
    {
        $this->command('schedule:list')->expectsOutputToContain('polygon:audit:prune')->assertSuccessful();
    }

    private function entry(string $at): void
    {
        DB::table(EventLog::TABLE)->insert([EventLog::ZONE => 'alpha', EventLog::ACCOUNT_ID => 1, EventLog::CHANNEL => 'security', EventLog::TYPE => 'sign_in', EventLog::CREATED_AT => $at]);
    }
}
