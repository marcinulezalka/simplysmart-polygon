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

namespace Simplysmart\Polygon\Tests\Integration\DictionaryUpdates;

use Illuminate\Support\Facades\Queue;
use RuntimeException;
use Simplysmart\Polygon\Contracts\DictionaryUpdater;
use Simplysmart\Polygon\Contracts\ZoneRegistry;
use Simplysmart\Polygon\DictionaryUpdates\DictionaryUpdateRejected;
use Simplysmart\Polygon\DictionaryUpdates\DictionaryUpdateRequests;
use Simplysmart\Polygon\DictionaryUpdates\DictionaryUpdaters;
use Simplysmart\Polygon\DictionaryUpdates\RunDictionaryUpdate;
use Simplysmart\Polygon\Enums\DictionaryUpdateStatus;
use Simplysmart\Polygon\Models\DictionaryUpdateRequest;
use Simplysmart\Polygon\Tests\Fixtures\Zones\AlphaAccount;
use Simplysmart\Polygon\Tests\Integration\Zones\ZoneTestCase;

/**
 * Prośby o aktualizację słowników (DictionaryUpdates\DictionaryUpdateRequests): jedna otwarta prośba na słownik,
 * zatwierdzenie wstawia zadanie do kolejki, decyzja tylko raz, wynik albo błąd słownika zapisany w prośbie.
 */
class DictionaryUpdateRequestsTest extends ZoneTestCase
{
    public static bool $fails = false;

    private DictionaryUpdateRequests $updates;

    protected function setUp(): void
    {
        parent::setUp();

        self::$fails = false;
        $this->app->make(DictionaryUpdaters::class)->add(TestDictionaryUpdater::class);
        $this->updates = $this->app->make(DictionaryUpdateRequests::class);
    }

    public function test_a_zone_has_one_open_request_per_dictionary_and_approval_queues_the_update(): void
    {
        Queue::fake();
        $first = $this->request();

        $this->assertSame($first->id, $this->request()->id);
        $this->assertSame(DictionaryUpdateStatus::Pending, $first->status);
        $this->assertSame('alpha', $first->zone);
        $this->assertSame('Słownik testowy', $first->name);

        $this->updates->approve($first, 7);

        Queue::assertPushed(RunDictionaryUpdate::class, static fn(RunDictionaryUpdate $job): bool => $job->request === $first->token);
        $this->assertSame(DictionaryUpdateStatus::Approved, $first->refresh()->status);
        $this->assertSame(7, $first->decided_by);
        $this->expectException(DictionaryUpdateRejected::class);
        $this->updates->reject($first, 7);
    }

    public function test_the_queued_update_saves_the_summary_or_the_error(): void
    {
        $done = $this->request();
        $this->updates->approve($done, 7);
        $this->assertSame(DictionaryUpdateStatus::Done, $done->refresh()->status);
        $this->assertSame('12 wpisów', $done->result);
        $this->assertNotNull($done->completed_at);

        self::$fails = true;
        $failed = $this->request();
        $this->assertNotSame($done->id, $failed->id);
        $this->updates->approve($failed, 7);
        $this->assertSame(DictionaryUpdateStatus::Failed, $failed->refresh()->status);
        $this->assertSame('Źródło niedostępne', $failed->result);
    }

    public function test_an_unknown_dictionary_is_rejected(): void
    {
        $this->expectException(DictionaryUpdateRejected::class);

        $this->updates->request('unknown', $this->app->make(ZoneRegistry::class)->get('alpha'), $this->account(AlphaAccount::class), null);
        $this->assertSame(0, DictionaryUpdateRequest::query()->count());
    }

    private function request(): DictionaryUpdateRequest
    {
        return $this->updates->request('test', $this->app->make(ZoneRegistry::class)->get('alpha'), AlphaAccount::query()->first() ?? $this->account(AlphaAccount::class), null);
    }
}

/**
 * Słownik testowy: podsumowanie albo błąd źródła (DictionaryUpdateRequestsTest::$fails).
 */
final class TestDictionaryUpdater implements DictionaryUpdater
{
    public function key(): string
    {
        return 'test';
    }

    public function label(): string
    {
        return 'Słownik testowy';
    }

    public function update(): string
    {
        if (DictionaryUpdateRequestsTest::$fails) {
            throw new RuntimeException('Źródło niedostępne');
        }

        return '12 wpisów';
    }
}
