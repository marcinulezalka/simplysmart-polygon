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

use Simplysmart\Polygon\Documentation\Contracts\DocumentationColumnsRenderer;
use Simplysmart\Polygon\Localization\PackageText;

/**
 * Domyślny renderer kolumn (bez `simplysmart/wiki`, więc i na produkcji): czyta artefakt wyeksportowany komendą
 * `wiki:export` (`<katalog źródła>/docs-static/<system>/<strefa>/<strona>.html`). Zawsze po jednym pliku na
 * konkretną, rzeczywistą strefę — nigdy nie dzielony między strefami, nawet gdy mają ten sam zestaw widocznych
 * źródeł: adresy w spisie bocznym (Documentation\DocumentationUrls::page()) idą przez bieżącą strefę żądania, więc
 * różnią się segmentem URL strefy nawet przy identycznej treści. Katalog bazowy jest zawsze katalogiem źródła tej
 * strony (`dirname($page->source->path)`), więc dwa źródła strefowe różnych paczek nigdy nie mogą nadpisać sobie
 * plików, nawet przy tej samej nazwie strefy.
 */
final readonly class StaticColumnsRenderer implements DocumentationColumnsRenderer
{
    private const string DIRECTORY = 'docs-static';

    public function render(DocumentationPage $page, string $zone): string
    {
        $file = $this->artifact($page, $zone);

        if (! is_file($file)) {
            return '<p>' . e(PackageText::get('documentation.not_published')) . '</p>';
        }

        return (string) file_get_contents($file);
    }

    private function artifact(DocumentationPage $page, string $zone): string
    {
        return dirname($page->source->path) . '/' . self::DIRECTORY . '/' . $page->source->system->value . '/' . $zone . '/' . $page->slug . '.html';
    }
}
