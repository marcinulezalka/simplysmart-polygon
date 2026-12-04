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
use Simplysmart\Polygon\Enums\LegalDocumentType;
use Simplysmart\Polygon\Legal\LegalDocumentHtml;
use Simplysmart\Polygon\Legal\LegalDocuments;
use Tests\TestCase;

/**
 * Publiczne strony dokumentów prawnych (`polygon.legal.show`): bieżąca i wcześniejsza wersja, spis treści z nagłówków,
 * treść bez surowego HTML-a, odnośniki do pozostałych dokumentów, 404 bez opublikowanej wersji.
 */
class PublicLegalDocumentTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config(['app.locale' => 'pl', 'polygon.locale.enabled' => ['pl']]);
    }

    public function test_the_current_and_earlier_versions_are_public(): void
    {
        $documents = $this->app->make(LegalDocuments::class);
        $documents->saveDraft(LegalDocumentType::Privacy, ['pl' => ['title' => 'Polityka prywatności', 'body' => "## Administrator\n\nPierwsza treść."]]);
        $documents->publish(LegalDocumentType::Privacy, 'pl');
        $documents->saveDraft(LegalDocumentType::Privacy, ['pl' => ['title' => 'Polityka prywatności', 'body' => "## Administrator\n\nDruga treść <script>alert(1)</script>\n\n## Twoje prawa\n\nPrawa."]]);
        $documents->publish(LegalDocumentType::Privacy, 'pl');
        $documents->saveDraft(LegalDocumentType::Cookies, ['pl' => ['title' => 'Cookies', 'body' => 'Treść.']]);
        $documents->publish(LegalDocumentType::Cookies, 'pl');

        $this->get(route('polygon.legal.show', ['document' => 'privacy']))->assertOk()
            ->assertSee('Wersja 2 z dnia')->assertSee('Druga treść')->assertDontSee('<script>alert(1)</script>', false)
            ->assertSee('<h2 id="administrator">', false)->assertSee('href="#twoje-prawa"', false)
            ->assertSee('Wersje dokumentu')->assertSee('Polityka cookies')->assertDontSee('To wcześniejsza wersja dokumentu.');
        $this->get(route('polygon.legal.show', ['document' => 'privacy', 'version' => 1]))->assertOk()
            ->assertSee('Pierwsza treść')->assertSee('To wcześniejsza wersja dokumentu.');
        $this->get(route('polygon.legal.show', ['document' => 'privacy', 'version' => 9]))->assertNotFound();
        $this->get(route('polygon.legal.show', ['document' => 'gdpr']))->assertNotFound();
        $this->get('/polygon/dokumenty/regulamin')->assertNotFound();
    }

    public function test_section_ids_are_unique_and_never_empty(): void
    {
        $body = LegalDocumentHtml::render("## Zakres\n\n## Zakres\n\n## ???");

        $this->assertSame([['id' => 'zakres', 'label' => 'Zakres'], ['id' => 'zakres-2', 'label' => 'Zakres'], ['id' => 'sekcja-3', 'label' => '???']], $body['toc']);
    }
}
