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

use Simplysmart\Polygon\Documentation\DocumentationSource;

/**
 * Renderuje przykład Preview (blok ` ```blade preview `) do HTML wstawianego w stronę: domyślnie
 * `Documentation\NullExampleRenderer` (zastępczy komunikat), a w środowisku deweloperskim z `simplysmart/wiki` —
 * `Simplysmart\Wiki\Documentation\PreviewExample` (żywa ramka Blade), nadpisuje ten binding.
 */
interface DocumentationExampleRenderer
{
    public function html(string $code, DocumentationSource $source, string $title): string;
}
