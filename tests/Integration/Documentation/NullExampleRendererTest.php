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

use Simplysmart\Polygon\Documentation\DocumentationSource;
use Simplysmart\Polygon\Documentation\DocumentationSystem;
use Simplysmart\Polygon\Documentation\NullExampleRenderer;
use Tests\TestCase;

/**
 * Domyślny renderer przykładu Preview bez `simplysmart/wiki` (Documentation\NullExampleRenderer): zastępczy
 * komunikat zamiast żywej ramki Blade, która wymaga renderowania na żywo.
 */
class NullExampleRendererTest extends TestCase
{
    public function test_it_shows_a_placeholder_instead_of_rendering_the_example(): void
    {
        $source = new DocumentationSource(DocumentationSystem::Preview, DocumentationSource::POLYGON, '/dev/null');

        $html = (new NullExampleRenderer())->html('<b>x</b>', $source, 'Tytuł');

        $this->assertStringContainsString('dostępny tylko w środowisku deweloperskim', $html);
    }
}
