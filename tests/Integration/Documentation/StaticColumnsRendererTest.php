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

namespace Simplysmart\Polygon\Tests\Integration\Documentation;

use Simplysmart\Polygon\Documentation\DocumentationPage;
use Simplysmart\Polygon\Documentation\DocumentationSource;
use Simplysmart\Polygon\Documentation\DocumentationSystem;
use Simplysmart\Polygon\Documentation\StaticColumnsRenderer;
use Tests\TestCase;

/**
 * Domyślny renderer kolumn bez `simplysmart/wiki` (Documentation\StaticColumnsRenderer): czyta artefakt wyeksportowany
 * `wiki:export`, a bez niego pokazuje zastępczą treść zamiast błędu.
 */
class StaticColumnsRendererTest extends TestCase
{
    public function test_a_page_without_an_exported_artifact_shows_a_placeholder_instead_of_failing(): void
    {
        $html = (new StaticColumnsRenderer())->render($this->page('nope'), 'alpha');

        $this->assertStringContainsString('nie jest jeszcze opublikowana', $html);
    }

    public function test_a_page_with_an_exported_artifact_reads_its_rendered_columns(): void
    {
        $html = (new StaticColumnsRenderer())->render($this->page('example'), 'alpha');

        $this->assertSame('<div class="pg-doc__columns"><p>Kolumny wyeksportowane.</p></div>', trim($html));
    }

    public function test_a_different_zone_reads_its_own_artifact_even_for_the_same_page(): void
    {
        $html = (new StaticColumnsRenderer())->render($this->page('example'), 'beta');

        $this->assertStringContainsString('nie jest jeszcze opublikowana', $html);
    }

    private function page(string $slug): DocumentationPage
    {
        $source = new DocumentationSource(DocumentationSystem::Wiki, DocumentationSource::POLYGON, dirname(__DIR__, 2) . '/Fixtures/Documentation/wiki');

        return new DocumentationPage($source, $slug, $source->path . '/' . $slug . '.md');
    }
}
