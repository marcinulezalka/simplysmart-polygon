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

namespace Simplysmart\Polygon\Tests\Integration\Panel;

use Illuminate\Support\Facades\Queue;
use RuntimeException;
use Simplysmart\Polygon\Contracts\DictionaryUpdater;
use Simplysmart\Polygon\Contracts\ZoneRegistry;
use Simplysmart\Polygon\Database\Seeders\HeroOrganizationSeeder;
use Simplysmart\Polygon\DictionaryUpdates\DictionaryUpdateRequests;
use Simplysmart\Polygon\DictionaryUpdates\DictionaryUpdaters;
use Simplysmart\Polygon\DictionaryUpdates\RunDictionaryUpdate;
use Simplysmart\Polygon\Enums\DictionaryUpdateStatus;
use Simplysmart\Polygon\Enums\LegalDocumentType;
use Simplysmart\Polygon\Install\Installer;
use Simplysmart\Polygon\Models\DictionaryUpdateRequest;
use Simplysmart\Polygon\Models\LegalDocument;
use Simplysmart\Polygon\Models\PolygonAccount;
use Simplysmart\Polygon\Queries\Legal\LegalDocumentVersions;
use Simplysmart\Polygon\Tests\Fixtures\Zones\AlphaAccount;
use Simplysmart\Polygon\Tests\Integration\Zones\ZoneTestCase;

/**
 * Sekcje ustawień panelu: dokumenty prawne (szkic, publikacja z autorem — kontem publikującym, odmowa bez treści) i prośby o aktualizację słowników
 * (zatwierdzenie w kolejce, odrzucenie, decyzja tylko raz); bez uprawnień — 403.
 */
class PanelSettingsTest extends ZoneTestCase
{
    use PanelAccounts;

    protected function setUp(): void
    {
        parent::setUp();

        config(['app.locale' => 'pl', 'polygon.locale.enabled' => ['pl']]);
        $this->seed(HeroOrganizationSeeder::class);
        $this->app->make(Installer::class)->install();
    }

    public function test_a_legal_document_draft_is_saved_and_published(): void
    {
        $this->signedIn($support = $this->support(), 'polygon');

        $this->get(route('polygon.legal-documents.index'))->assertOk()->assertSee('Polityka prywatności')->assertSee('Zapisz szkic');
        $this->put(route('polygon.legal-documents.update', ['document' => 'gdpr']), ['title' => ['pl' => 'RODO'], 'body' => ['pl' => '']])
            ->assertRedirect(route('polygon.legal-documents.index', ['document' => 'gdpr']));
        $this->post(route('polygon.legal-documents.publish', ['document' => 'gdpr']))->assertRedirect();
        $this->assertNull($this->app->make(LegalDocumentVersions::class)->current(LegalDocumentType::Gdpr));

        $this->put(route('polygon.legal-documents.update', ['document' => 'gdpr']), ['title' => ['pl' => 'RODO'], 'body' => ['pl' => 'Treść']]);
        $this->post(route('polygon.legal-documents.publish', ['document' => 'gdpr']));

        $this->assertSame([1], LegalDocument::query()->whereNotNull('published_at')->pluck('version')->all());
        $this->assertSame($support->name, $this->app->make(LegalDocumentVersions::class)->current(LegalDocumentType::Gdpr)?->publishedBy());
        $this->get(route('polygon.legal-documents.index', ['document' => 'gdpr']))->assertOk()->assertSee('Opublikowano: RODO, wersja 1.')->assertSee('Bieżąca');
        $this->get('/polygon/settings/legal/unknown')->assertNotFound();
    }

    public function test_a_dictionary_update_request_is_approved_or_rejected_once(): void
    {
        Queue::fake();
        $this->app->make(DictionaryUpdaters::class)->add(PanelTestDictionary::class);
        $updates = $this->app->make(DictionaryUpdateRequests::class);
        $alpha = $this->app->make(ZoneRegistry::class)->get('alpha');
        $first = $updates->request('panel-test', $alpha, $this->account(AlphaAccount::class), null);
        $this->signedIn($this->support(), 'polygon');

        $this->get(route('polygon.dictionary-updates.index'))->assertOk()->assertSee('Słownik panelu')->assertSee('Zatwierdź');
        $this->post(route('polygon.dictionary-updates.approve', ['dictionaryRequest' => $first->token]))->assertRedirect(route('polygon.dictionary-updates.index'));

        Queue::assertPushed(RunDictionaryUpdate::class);
        $this->post(route('polygon.dictionary-updates.reject', ['dictionaryRequest' => $first->token]));
        $this->assertSame(DictionaryUpdateStatus::Approved, $first->refresh()->status);
        $this->post(route('polygon.dictionary-updates.reject', ['dictionaryRequest' => 'unknown']))->assertNotFound();
        $this->assertSame(1, DictionaryUpdateRequest::query()->count());
    }

    public function test_an_account_without_permissions_cannot_open_settings(): void
    {
        $this->signedIn($this->account(PolygonAccount::class, ['email' => 'guest@example.com']), 'polygon');

        $this->get(route('polygon.legal-documents.index'))->assertForbidden();
        $this->get(route('polygon.dictionary-updates.index'))->assertForbidden();
        $this->post(route('polygon.legal-documents.publish', ['document' => 'gdpr']))->assertForbidden();
    }
}

/**
 * Słownik testowy panelu.
 */
final class PanelTestDictionary implements DictionaryUpdater
{
    public function key(): string
    {
        return 'panel-test';
    }

    public function label(): string
    {
        return 'Słownik panelu';
    }

    public function update(): string
    {
        throw new RuntimeException('Nie w tym teście.');
    }
}
