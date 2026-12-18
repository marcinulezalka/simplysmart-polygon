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

namespace Simplysmart\Polygon\Documentation;

use Simplysmart\Polygon\Documentation\Contracts\DocumentationExampleRenderer;
use Simplysmart\Polygon\Localization\PackageText;

/**
 * Domyślny renderer przykładu Preview (bez `simplysmart/wiki`, więc i na produkcji): przykłady Preview wymagają
 * żywego renderowania Blade (motyw i rozmiar czcionki gościa), więc nie da się ich wyeksportować statycznie —
 * zamiast ramki pokazuje zastępczy komunikat.
 */
final readonly class NullExampleRenderer implements DocumentationExampleRenderer
{
    public function html(string $code, DocumentationSource $source, string $title): string
    {
        return '<p class="pg-doc-example-unavailable">' . e(PackageText::get('documentation.example_unavailable')) . '</p>';
    }
}
