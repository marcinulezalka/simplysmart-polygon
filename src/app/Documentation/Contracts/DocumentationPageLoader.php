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

namespace Simplysmart\Polygon\Documentation\Contracts;

use Simplysmart\Polygon\Documentation\DocumentationPage;
use Simplysmart\Polygon\Documentation\RenderedPage;

/**
 * Wczytuje stronę dokumentacji jako `RenderedPage`: domyślnie `Documentation\StaticPageLoader` (czyta wyeksportowany
 * artefakt, `docs/dokumentacja.md`), a w środowisku deweloperskim z `simplysmart/wiki` —
 * `Simplysmart\Wiki\Documentation\LivePageLoader` (renderuje Markdown na żywo, nadpisuje ten binding).
 */
interface DocumentationPageLoader
{
    public function load(DocumentationPage $page): RenderedPage;
}
