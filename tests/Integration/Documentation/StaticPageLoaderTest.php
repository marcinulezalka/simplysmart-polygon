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
use Simplysmart\Polygon\Documentation\StaticPageLoader;
use Tests\TestCase;

/**
 * Domyślny loader strony bez `simplysmart/wiki` (Documentation\StaticPageLoader): czyta artefakt wyeksportowany
 * `wiki:export`, a bez niego pokazuje zastępczą treść zamiast błędu (teksty `documentation.*` — kontener Laravela).
 */
class StaticPageLoaderTest extends TestCase
{
    public function test_a_page_without_an_exported_artifact_shows_a_placeholder_instead_of_failing(): void
    {
        $rendered = (new StaticPageLoader())->load($this->page('nope'));

        $this->assertSame([], $rendered->headings);
        $this->assertSame([], $rendered->examples);
        $this->assertStringContainsString('nie jest jeszcze opublikowana', $rendered->html);
    }

    public function test_a_page_with_an_exported_artifact_reads_its_rendered_content(): void
    {
        $rendered = (new StaticPageLoader())->load($this->page('example'));

        $this->assertSame('Przykład', $rendered->title);
        $this->assertSame('<p>Treść wyeksportowana.</p>', $rendered->html);
    }

    private function page(string $slug): DocumentationPage
    {
        $source = new DocumentationSource(DocumentationSystem::Wiki, DocumentationSource::POLYGON, dirname(__DIR__, 2) . '/Fixtures/Documentation/wiki');

        return new DocumentationPage($source, $slug, $source->path . '/' . $slug . '.md');
    }
}
