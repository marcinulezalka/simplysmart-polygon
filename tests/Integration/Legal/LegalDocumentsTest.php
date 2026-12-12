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

namespace Simplysmart\Polygon\Tests\Integration\Legal;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Simplysmart\Polygon\Enums\LegalDocumentType;
use Simplysmart\Polygon\Legal\LegalDocumentRejected;
use Simplysmart\Polygon\Legal\LegalDocuments;
use Simplysmart\Polygon\Models\LegalDocument;
use Simplysmart\Polygon\Queries\Legal\LegalDocumentVersions;
use Tests\TestCase;

/**
 * Dokumenty prawne w wersjach (Legal\LegalDocuments, Queries\Legal\LegalDocumentVersions): szkic z treścią bieżącej
 * wersji, publikacja z kolejnym numerem tylko z treścią w języku domyślnym i pierwsze wersje z szablonów
 * (`polygon:legal:seed`, idempotentnie).
 */
class LegalDocumentsTest extends TestCase
{
    use RefreshDatabase;

    private LegalDocuments $documents;

    private LegalDocumentVersions $versions;

    protected function setUp(): void
    {
        parent::setUp();

        config(['app.locale' => 'pl', 'polygon.locale.enabled' => ['pl'], 'polygon.legal.controller' => ['name' => 'Ewa Kowalska', 'email' => 'dane@example.com']]);
        $this->documents = $this->app->make(LegalDocuments::class);
        $this->versions = $this->app->make(LegalDocumentVersions::class);
    }

    public function test_a_draft_is_published_as_the_next_version_and_the_next_draft_starts_from_it(): void
    {
        $this->documents->saveDraft(LegalDocumentType::Privacy, ['pl' => ['title' => 'Polityka', 'body' => 'Treść 1']]);
        $first = $this->documents->publish(LegalDocumentType::Privacy, 'pl');

        $this->assertSame(1, $first->version);
        $this->assertNotNull($first->published_at);
        $this->assertNull($first->publishedBy());
        $this->assertSame('Treść 1', $this->documents->draft(LegalDocumentType::Privacy)->content('pl')['body']);

        $this->documents->saveDraft(LegalDocumentType::Privacy, ['pl' => ['title' => 'Polityka', 'body' => 'Treść 2']]);
        $second = $this->documents->publish(LegalDocumentType::Privacy, 'pl', 'Anna Nowak');

        $this->assertSame(2, $second->version);
        $this->assertSame('Anna Nowak', $second->refresh()->publishedBy());
        $this->assertSame($second->id, $this->versions->current(LegalDocumentType::Privacy)?->id);
        $this->assertSame([LegalDocumentType::Privacy], $this->versions->publishedTypes());
        $this->assertSame('Treść 1', $first->refresh()->content('pl')['body']);
    }

    public function test_a_draft_without_content_in_the_default_language_is_not_published(): void
    {
        $this->expectException(LegalDocumentRejected::class);

        $this->documents->saveDraft(LegalDocumentType::Gdpr, ['pl' => ['title' => 'RODO', 'body' => ' ']]);
        $this->documents->publish(LegalDocumentType::Gdpr, 'pl');
    }

    public function test_templates_publish_first_versions_once_with_the_data_controller(): void
    {
        $this->assertSame(0, Artisan::call('polygon:legal:seed'));
        Artisan::call('polygon:legal:seed');

        $this->assertSame(3, LegalDocument::query()->count());
        $privacy = $this->versions->current(LegalDocumentType::Privacy);
        $this->assertSame('Polityka prywatności', $privacy?->content('pl')['title']);
        $this->assertStringContainsString('Ewa Kowalska, e-mail: dane@example.com', $privacy->content('pl')['body']);
        $this->assertStringNotContainsString(':consent_days', $this->versions->current(LegalDocumentType::Cookies)?->content('pl')['body'] ?? ':consent_days');
    }
}
