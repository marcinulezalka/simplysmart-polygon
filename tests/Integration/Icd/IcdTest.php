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

namespace Simplysmart\Polygon\Tests\Integration\Icd;

use Illuminate\Console\Scheduling\Event;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Simplysmart\Polygon\Contracts\ZoneRegistry;
use Simplysmart\Polygon\Database\ColumnNames;
use Simplysmart\Polygon\DictionarySync\DictionarySyncRunner;
use Simplysmart\Polygon\DictionarySync\RunDictionarySync;
use Simplysmart\Polygon\DictionaryUpdates\DictionaryUpdateRequests;
use Simplysmart\Polygon\Enums\DictionarySyncStatus;
use Simplysmart\Polygon\Enums\DictionarySyncTrigger;
use Simplysmart\Polygon\Enums\DictionaryUpdateStatus;
use Simplysmart\Polygon\Icd\IcdUpdater;
use Simplysmart\Polygon\Install\Installer;
use Simplysmart\Polygon\Models\DictionarySync;
use Simplysmart\Polygon\Models\IcdCode;
use Simplysmart\Polygon\Tests\Fixtures\Zones\AlphaAccount;
use Simplysmart\Polygon\Tests\Integration\Panel\PanelAccounts;
use Simplysmart\Polygon\Tests\Integration\Zones\ZoneTestCase;

/**
 * ICD-10: synchronizacja zasobu FHIR z Centrum e-Zdrowia (dodane, zmienione, wycofane kody — drzewo kodów
 * nadrzędnych liczone raz), zasób bez kodów i źródło niedostępne, komenda i harmonogram, zatwierdzona prośba strefy,
 * zakładka słowników panelu (lista, wyszukiwanie, import CSV, uprawnienia, synchronizacja).
 */
class IcdTest extends ZoneTestCase
{
    use PanelAccounts;

    private const string URL = 'https://isus.example.test/smpl/ValueSet-PLICD10.json';

    private string $resource = '';

    private int $status = 200;

    protected function setUp(): void
    {
        parent::setUp();

        Http::preventStrayRequests();
        Http::fake([self::URL => fn(): mixed => Http::response($this->resource, $this->status, ['Content-Type' => 'application/fhir+json'])]);
        config(['app.locale' => 'pl', 'polygon.icd10.url' => self::URL, 'polygon.dictionary_sync.retries' => 0]);
    }

    public function test_the_dictionary_is_synchronised_with_the_code_tree_counted_once(): void
    {
        $runner = $this->app->make(DictionarySyncRunner::class);

        $this->fakeResource('fhir-first.json');
        $first = $runner->runNow(IcdUpdater::KEY, DictionarySyncTrigger::Admin);

        $this->assertSame(DictionarySyncStatus::Completed, $first->status, (string) $first->error);
        $this->assertSame(['added' => 4, 'updated' => 0, 'deactivated' => 0, 'total' => 4], $first->result);
        $parent = IcdCode::query()->where(IcdCode::CODE, 'I10')->firstOrFail();
        $this->assertSame('Samoistne (pierwotne) nadciśnienie tętnicze', $parent->name);
        $this->assertNull($parent->parent_code);
        $child = IcdCode::query()->where(IcdCode::CODE, 'I10.0')->firstOrFail();
        $this->assertSame('I10', $child->parent_code);
        $this->assertSame($child->computeChecksum(), $child->checksum);

        $this->fakeResource('fhir-second.json');
        $second = $runner->runNow(IcdUpdater::KEY, DictionarySyncTrigger::Schedule);

        $this->assertSame(['added' => 1, 'updated' => 1, 'deactivated' => 2, 'total' => 3], $second->result);
        $this->assertSame('Nadciśnienie samoistne (zmiana nazwy)', $parent->refresh()->name);
        $this->assertFalse(IcdCode::query()->where(IcdCode::CODE, 'A00')->firstOrFail()->is_active);
        $this->assertFalse(IcdCode::query()->where(IcdCode::CODE, 'J00')->firstOrFail()->is_active);

        $third = $runner->runNow(IcdUpdater::KEY, DictionarySyncTrigger::Schedule);
        $this->assertSame(['added' => 0, 'updated' => 0, 'deactivated' => 0, 'total' => 3], $third->result);
    }

    public function test_a_resource_without_codes_or_an_unavailable_source_fails_without_withdrawing_anything(): void
    {
        $runner = $this->app->make(DictionarySyncRunner::class);
        $this->fakeResource('fhir-first.json');
        $runner->runNow(IcdUpdater::KEY, DictionarySyncTrigger::Admin);

        $this->fakeResource('fhir-empty.json');
        $empty = $runner->runNow(IcdUpdater::KEY, DictionarySyncTrigger::Admin);
        $this->assertSame(DictionarySyncStatus::Failed, $empty->status);
        $this->assertStringContainsString('no codes', (string) $empty->error);

        $this->resource = '';
        $this->status = 503;
        $unavailable = $runner->runNow(IcdUpdater::KEY, DictionarySyncTrigger::Admin);
        $this->assertSame(DictionarySyncStatus::Failed, $unavailable->status);
        $this->assertStringContainsString('503', (string) $unavailable->error);

        $this->assertSame(4, IcdCode::query()->where(ColumnNames::IS_ACTIVE, true)->count());
    }

    public function test_the_command_queues_a_run_or_runs_now_and_the_schedule_runs_weekly(): void
    {
        $this->fakeResource('fhir-first.json');
        $this->command('polygon:icd:sync', ['--now' => true])->expectsOutputToContain('Dodano: 4')->assertSuccessful();

        Queue::fake();
        $this->command('polygon:icd:sync')->assertSuccessful();
        Queue::assertPushed(RunDictionarySync::class, static fn(RunDictionarySync $job): bool => $job->uniqueId() === IcdUpdater::KEY);
        $this->assertSame(DictionarySyncTrigger::Schedule, DictionarySync::query()->latest('id')->firstOrFail()->trigger);

        $events = array_filter($this->app->make(Schedule::class)->events(), static fn(Event $event): bool => str_contains((string) $event->command, 'polygon:icd:sync'));
        $this->assertCount(1, $events);
        $this->assertSame('30 3 * * 0', array_values($events)[0]->expression);
    }

    public function test_an_approved_zone_request_synchronises_the_dictionary(): void
    {
        $this->fakeResource('fhir-first.json');
        $updates = $this->app->make(DictionaryUpdateRequests::class);
        $account = $this->account(AlphaAccount::class);
        $request = $updates->request(IcdUpdater::KEY, $this->app->make(ZoneRegistry::class)->get('alpha'), $account, null);
        $this->assertSame('Słownik ICD-10', $request->name);

        $updates->approve($request, 7);

        $this->assertSame(DictionaryUpdateStatus::Done, $request->refresh()->status);
        $sync = DictionarySync::query()->sole();
        $this->assertSame(DictionarySyncTrigger::Request, $sync->trigger);
        $this->assertSame('alpha', $sync->zone);
        $this->assertSame(4, IcdCode::query()->count());
    }

    public function test_the_panel_tab_lists_searches_imports_and_synchronises_with_permissions(): void
    {
        $this->app->make(Installer::class)->install();
        $this->fakeResource('fhir-first.json');
        $this->app->make(DictionarySyncRunner::class)->runNow(IcdUpdater::KEY, DictionarySyncTrigger::Schedule);
        $route = route('polygon.dictionaries.icd');

        $this->signedIn($this->polygonAccount('Bez ról', 'none@example.com'), 'polygon');
        $this->get($route)->assertForbidden();

        $this->signedIn($this->polygonAccount('Wsparcie', 'support-view@example.com', ['support']), 'polygon');
        $this->get($route)->assertOk()->assertSee('I10')->assertSee('Harmonogram')->assertDontSee(route('polygon.dictionaries.icd.sync'))->assertDontSee('https://rsk3.ezdrowie.gov.pl/');
        $this->get($route . '?q=cholera')->assertOk()->assertSee('A00')->assertDontSee('J00');
        $this->get($route . '?q=J00')->assertOk()->assertSee('Ostre zapalenie nosogardła');
        $this->post(route('polygon.dictionaries.icd.sync'))->assertForbidden();
        $this->post(route('polygon.dictionaries.icd.import'))->assertForbidden();

        Queue::fake();
        $this->signedIn($this->support(), 'polygon');
        $this->get($route)->assertOk()->assertSee(route('polygon.dictionaries.icd.sync'))->assertSee('https://rsk3.ezdrowie.gov.pl/');
        $this->post(route('polygon.dictionaries.icd.sync'))->assertRedirect($route)->assertSessionHas('status');
        Queue::assertPushed(RunDictionarySync::class);
        $running = DictionarySync::query()->latest('id')->firstOrFail();
        $this->assertSame(DictionarySyncTrigger::Admin, $running->trigger);
        $this->assertSame('polygon', $running->zone);

        $path = tempnam(sys_get_temp_dir(), 'icd') . '.csv';
        file_put_contents($path, "kod;nazwa;nadrzedny\nH90.3;Obustronny niedosłuch odbiorczy;H90\n");
        $this->post(route('polygon.dictionaries.icd.import'), ['file' => new UploadedFile($path, 'icd.csv', 'text/csv', null, true)])
            ->assertRedirect($route)->assertSessionHas('status');
        $this->assertTrue(IcdCode::query()->where(IcdCode::CODE, 'H90.3')->exists());

        $this->post(route('polygon.dictionaries.icd.sync'))->assertRedirect($route)->assertSessionHasErrors('sync');
    }

    public function test_import_reads_the_rsk3_export_zipped_or_as_plain_xml_with_range_codes_and_parents(): void
    {
        Storage::fake('local');
        $this->app->make(Installer::class)->install();
        $route = route('polygon.dictionaries.icd');
        $this->signedIn($this->support(), 'polygon');

        $zip = dirname(__DIR__, 2) . '/Fixtures/Icd/rsk3-export.zip';
        $this->post(route('polygon.dictionaries.icd.import'), ['file' => new UploadedFile($zip, 'rsk3-export.zip', 'application/zip', null, true)])
            ->assertRedirect($route)->assertSessionHas('status');

        $this->assertSame(4, IcdCode::query()->count());
        $archived = Storage::disk('local')->files('polygon/icd10-imports');
        $this->assertCount(1, $archived, 'Zaimportowany plik zostaje zarchiwizowany do weryfikacji.');
        $this->assertStringContainsString('rsk3-export.zip', $archived[0]);
        $chapter = IcdCode::query()->where(IcdCode::CODE, 'A00–B99')->firstOrFail();
        $this->assertSame('Rozdział I - Wybrane choroby zakaźne i pasożytnicze', $chapter->name);
        $this->assertNull($chapter->parent_code);
        $block = IcdCode::query()->where(IcdCode::CODE, 'A00–A09')->firstOrFail();
        $this->assertSame('A00–B99', $block->parent_code);
        $category = IcdCode::query()->where(IcdCode::CODE, 'A00')->firstOrFail();
        $this->assertSame('Cholera', $category->name);
        $this->assertSame('A00–A09', $category->parent_code, 'Pusty węzeł grupujący pomija się, ale jego kod nadrzędny i tak przechodzi do dziecka.');
        $this->assertSame('A00', IcdCode::query()->where(IcdCode::CODE, 'A00.0')->value(IcdCode::PARENT_CODE));

        IcdCode::query()->delete();
        $xml = dirname(__DIR__, 2) . '/Fixtures/Icd/rsk3-export.xml';
        $this->post(route('polygon.dictionaries.icd.import'), ['file' => new UploadedFile($xml, 'rsk3-export.xml', 'text/xml', null, true)])
            ->assertRedirect($route)->assertSessionHas('status');
        $this->assertSame(4, IcdCode::query()->count());
    }

    public function test_import_rejects_a_zip_without_an_xml_file(): void
    {
        Storage::fake('local');
        $this->app->make(Installer::class)->install();
        $route = route('polygon.dictionaries.icd');
        $this->signedIn($this->support(), 'polygon');

        $zip = dirname(__DIR__, 2) . '/Fixtures/Icd/rsk3-no-xml.zip';
        $this->post(route('polygon.dictionaries.icd.import'), ['file' => new UploadedFile($zip, 'rsk3-no-xml.zip', 'application/zip', null, true)])
            ->assertRedirect($route)->assertSessionHasErrors('file');
        $this->assertSame(0, IcdCode::query()->count());
        $this->assertSame([], Storage::disk('local')->files('polygon/icd10-imports'), 'Plik, którego nie udało się zaimportować, nie trafia do archiwum.');
    }

    private function fakeResource(string $file): void
    {
        $this->resource = (string) file_get_contents(dirname(__DIR__, 2) . '/Fixtures/Icd/' . $file);
        $this->status = 200;
    }
}
