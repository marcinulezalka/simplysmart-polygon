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

namespace Simplysmart\Polygon\Tests\Integration\DictionarySync;

use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Queue;
use RuntimeException;
use Simplysmart\Polygon\Contracts\SyncableDictionary;
use Simplysmart\Polygon\Contracts\ZoneRegistry;
use Simplysmart\Polygon\Database\ColumnNames;
use Simplysmart\Polygon\DictionarySync\DictionarySyncBusy;
use Simplysmart\Polygon\DictionarySync\DictionarySyncResult;
use Simplysmart\Polygon\DictionarySync\DictionarySyncRunner;
use Simplysmart\Polygon\DictionarySync\DictionarySyncs;
use Simplysmart\Polygon\DictionarySync\DictionarySyncState;
use Simplysmart\Polygon\DictionarySync\DictionaryUpsert;
use Simplysmart\Polygon\DictionarySync\RunDictionarySync;
use Simplysmart\Polygon\DictionarySync\RunsThroughSyncRunner;
use Simplysmart\Polygon\DictionarySync\TemporaryFiles;
use Simplysmart\Polygon\DictionaryUpdates\DictionaryUpdateRequests;
use Simplysmart\Polygon\DictionaryUpdates\DictionaryUpdaters;
use Simplysmart\Polygon\Enums\DictionarySyncStatus;
use Simplysmart\Polygon\Enums\DictionarySyncTrigger;
use Simplysmart\Polygon\Enums\DictionaryUpdateStatus;
use Simplysmart\Polygon\Models\DictionarySync;
use Simplysmart\Polygon\Queries\DictionarySyncs\LatestDictionarySync;
use Simplysmart\Polygon\Tests\Fixtures\Database\SyncItem;
use Simplysmart\Polygon\Tests\Fixtures\Zones\AlphaAccount;
use Simplysmart\Polygon\Tests\Integration\Zones\ZoneTestCase;

/**
 * Wspólny silnik synchronizacji słowników: przebieg „trwa” najwyżej jeden na słownik, runner zapisuje wynik albo błąd
 * i zawsze usuwa pliki tymczasowe, DictionaryUpsert liczy dodane / zmienione / wycofane dokładnie, a ostatni przebieg
 * ma opis inicjatora; zatwierdzona prośba wykonuje się jako przebieg „prośba” ze strefą i kontem prośby.
 */
class DictionarySyncRunnerTest extends ZoneTestCase
{
    /**
     * @var list<array<string, mixed>>
     */
    public static array $rows = [];

    public static ?string $failure = null;

    /**
     * @var list<string>
     */
    public static array $files = [];

    protected function setUp(): void
    {
        parent::setUp();

        SyncItem::createTable();
        self::$rows = [['code' => 'A', 'name' => 'Alfa'], ['code' => 'B', 'name' => 'Beta']];
        self::$failure = null;
        self::$files = [];
        $this->app->make(DictionaryUpdaters::class)->add(TestSyncableDictionary::class);
    }

    public function test_a_queued_run_saves_the_result_and_removes_temporary_files(): void
    {
        $sync = $this->app->make(DictionarySyncs::class)->start(TestSyncableDictionary::KEY, DictionarySyncTrigger::Admin);

        $sync->refresh();
        $this->assertSame(DictionarySyncStatus::Completed, $sync->status);
        $this->assertSame(['added' => 2, 'updated' => 0, 'deactivated' => 0, 'total' => 2], $sync->result);
        $this->assertSame('Słownik testowy', $sync->name);
        $this->assertNotNull($sync->finished_at);
        $this->assertNotNull($sync->duration_ms);
        $this->assertNotSame([], self::$files);
        $this->assertFileDoesNotExist(self::$files[0]);
        $this->assertSame(2, SyncItem::query()->where(ColumnNames::IS_ACTIVE, true)->count());
    }

    public function test_a_failing_source_marks_the_run_failed_and_still_removes_temporary_files(): void
    {
        self::$failure = 'Źródło niedostępne';

        $sync = $this->app->make(DictionarySyncRunner::class)->runNow(TestSyncableDictionary::KEY, DictionarySyncTrigger::Schedule);

        $this->assertSame(DictionarySyncStatus::Failed, $sync->status);
        $this->assertSame('Źródło niedostępne', $sync->error);
        $this->assertFileDoesNotExist(self::$files[0]);
    }

    public function test_only_one_run_per_dictionary_is_running_and_the_job_is_unique(): void
    {
        Queue::fake();
        $syncs = $this->app->make(DictionarySyncs::class);
        $syncs->start(TestSyncableDictionary::KEY, DictionarySyncTrigger::Admin);

        Queue::assertPushed(RunDictionarySync::class, static fn(RunDictionarySync $job): bool => $job->uniqueId() === TestSyncableDictionary::KEY);

        try {
            $syncs->start(TestSyncableDictionary::KEY, DictionarySyncTrigger::Admin);
            $this->fail('A second run must not start while the first is running.');
        } catch (DictionarySyncBusy) {
            Queue::assertPushed(RunDictionarySync::class, 1);
        }

        $this->assertSame(1, DictionarySync::query()->count());
    }

    public function test_a_stale_running_run_is_interrupted_and_does_not_block(): void
    {
        Queue::fake();
        $syncs = $this->app->make(DictionarySyncs::class);
        $stale = $syncs->begin(TestSyncableDictionary::KEY, DictionarySyncTrigger::Admin);
        $stale->forceFill([DictionarySync::STARTED_AT => Carbon::now()->subDay()])->save();

        $syncs->start(TestSyncableDictionary::KEY, DictionarySyncTrigger::Admin);

        $this->assertSame(DictionarySyncStatus::Failed, $stale->refresh()->status);
    }

    public function test_upsert_counts_added_updated_unchanged_and_restored_rows_exactly(): void
    {
        $upsert = $this->app->make(DictionaryUpsert::class);
        $upsert->store(SyncItem::class, ['code'], [
            ['code' => 'KEEP', 'name' => 'Bez zmian'],
            ['code' => 'EDIT', 'name' => 'Stara nazwa'],
            ['code' => 'BACK', 'name' => 'Wycofany'],
        ], 'first');
        $withdrawn = SyncItem::query()->where('code', 'BACK')->firstOrFail();
        $withdrawn->forceFill([ColumnNames::IS_ACTIVE => false])->save();

        $result = $upsert->store(SyncItem::class, ['code'], [
            ['code' => 'N1', 'name' => 'Nowy 1'],
            ['code' => 'N2', 'name' => 'Nowy 2'],
            ['code' => 'N3', 'name' => 'Nowy 3'],
            ['code' => 'EDIT', 'name' => 'Nowa nazwa'],
            ['code' => 'KEEP', 'name' => 'Bez zmian'],
            ['code' => 'BACK', 'name' => 'Wycofany'],
        ], 'second');

        $this->assertSame(['added' => 3, 'updated' => 2, 'deactivated' => 0, 'total' => 6], $result->toArray());
        $this->assertTrue($withdrawn->refresh()->is_active);
        $edited = SyncItem::query()->where('code', 'EDIT')->firstOrFail();
        $this->assertSame('Nowa nazwa', $edited->name);
        $this->assertSame($edited->computeChecksum(), $edited->checksum);
        $this->assertSame('second', SyncItem::query()->where('code', 'KEEP')->value(ColumnNames::LAST_SYNC_TOKEN));
        $added = SyncItem::query()->where('code', 'N1')->value(ColumnNames::TOKEN);
        $this->assertIsString($added);
        $this->assertSame(64, strlen($added));

        $this->assertSame(0, $upsert->store(SyncItem::class, ['code'], [['code' => 'N1', 'name' => 'Nowy 1']], 'third')->updated);
        $this->assertSame(5, $upsert->deactivateMissing(SyncItem::query(), 'third'));
        $kept = SyncItem::query()->where('code', 'KEEP')->firstOrFail();
        $this->assertFalse($kept->is_active);
        $this->assertSame($kept->computeChecksum(), $kept->checksum);
        $this->assertSame(1, SyncItem::query()->where(ColumnNames::IS_ACTIVE, true)->count());
        $this->assertSame(6, SyncItem::query()->count());
    }

    public function test_the_latest_run_describes_its_initiator(): void
    {
        $runner = $this->app->make(DictionarySyncRunner::class);
        $latest = $this->app->make(LatestDictionarySync::class);
        $none = $latest->for(TestSyncableDictionary::KEY);
        $this->assertNull($none);

        $runner->runNow(TestSyncableDictionary::KEY, DictionarySyncTrigger::Schedule);
        $this->assertSame('Harmonogram', $this->latestState($latest)->initiator);

        $this->travel(1)->minutes();
        $runner->runNow(TestSyncableDictionary::KEY, DictionarySyncTrigger::Admin);
        $this->assertSame('Administrator', $this->latestState($latest)->initiator);

        $this->travel(1)->minutes();
        $account = $this->account(AlphaAccount::class);
        $runner->runNow(TestSyncableDictionary::KEY, DictionarySyncTrigger::Zone, 'alpha', $account->id);
        $state = $this->latestState($latest);
        $this->assertSame($account->name, $state->initiator);
        $this->assertSame('Dodano: 0, zmieniono: 0, wycofano: 0 (wierszy źródła: 2).', $state->summary());

        $this->travel(1)->minutes();
        $runner->runNow(TestSyncableDictionary::KEY, DictionarySyncTrigger::Zone, 'alpha', 999999);
        $this->assertSame('konto usunięte', $this->latestState($latest)->initiator);
    }

    /**
     * Ostatni przebieg słownika testowego — test wymaga, żeby istniał.
     */
    private function latestState(LatestDictionarySync $latest): DictionarySyncState
    {
        $state = $latest->for(TestSyncableDictionary::KEY);
        $this->assertInstanceOf(DictionarySyncState::class, $state);

        return $state;
    }

    public function test_an_approved_request_runs_as_a_request_sync_with_the_requesting_zone_and_account(): void
    {
        $updates = $this->app->make(DictionaryUpdateRequests::class);
        $account = $this->account(AlphaAccount::class);
        $request = $updates->request(TestSyncableDictionary::KEY, $this->app->make(ZoneRegistry::class)->get('alpha'), $account, null);

        $updates->approve($request, 7);

        $this->assertSame(DictionaryUpdateStatus::Done, $request->refresh()->status);
        $this->assertSame('Dodano: 2, zmieniono: 0, wycofano: 0 (wierszy źródła: 2).', $request->result);
        $sync = DictionarySync::query()->firstOrFail();
        $this->assertSame(DictionarySyncTrigger::Request, $sync->trigger);
        $this->assertSame('alpha', $sync->zone);
        $this->assertSame($account->id, $sync->account_id);
    }

    public function test_an_approved_request_fails_while_another_run_is_running(): void
    {
        Queue::fake();
        $this->app->make(DictionarySyncs::class)->start(TestSyncableDictionary::KEY, DictionarySyncTrigger::Admin);
        $updates = $this->app->make(DictionaryUpdateRequests::class);
        $request = $updates->request(TestSyncableDictionary::KEY, $this->app->make(ZoneRegistry::class)->get('alpha'), $this->account(AlphaAccount::class), null);
        $updates->approve($request, 7);

        $updates->run($request->refresh());

        $this->assertSame(DictionaryUpdateStatus::Failed, $request->refresh()->status);
        $this->assertSame('Trwa inna synchronizacja tego słownika — wyślij prośbę ponownie później.', $request->result);
    }

    public function test_update_without_context_runs_through_the_runner(): void
    {
        $summary = $this->app->make(TestSyncableDictionary::class)->update();

        $this->assertSame('Dodano: 2, zmieniono: 0, wycofano: 0 (wierszy źródła: 2).', $summary);
        $this->assertSame(DictionarySyncTrigger::Request, DictionarySync::query()->firstOrFail()->trigger);
    }
}

/**
 * Słownik testowy: wiersze z DictionarySyncRunnerTest::$rows przez DictionaryUpsert, plik tymczasowy w każdym
 * przebiegu, błąd źródła z DictionarySyncRunnerTest::$failure.
 */
final readonly class TestSyncableDictionary implements SyncableDictionary
{
    use RunsThroughSyncRunner;

    public const string KEY = 'test-sync';

    public function __construct(
        private DictionaryUpsert $upsert,
        private DictionarySyncRunner $syncRunner,
    ) {}

    protected function syncRunner(): DictionarySyncRunner
    {
        return $this->syncRunner;
    }

    public function key(): string
    {
        return self::KEY;
    }

    public function label(): string
    {
        return 'Słownik testowy';
    }

    public function sync(string $syncToken, TemporaryFiles $files): DictionarySyncResult
    {
        $path = $files->path();
        DictionarySyncRunnerTest::$files[] = $path;
        file_put_contents($path, 'dane');

        if (DictionarySyncRunnerTest::$failure !== null) {
            throw new RuntimeException(DictionarySyncRunnerTest::$failure);
        }

        $result = $this->upsert->store(SyncItem::class, ['code'], DictionarySyncRunnerTest::$rows, $syncToken);

        return $result->withDeactivated($this->upsert->deactivateMissing(SyncItem::query(), $syncToken));
    }
}
