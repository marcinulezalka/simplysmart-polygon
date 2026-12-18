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

use Simplysmart\Polygon\Documentation\Contracts\DocumentationPageLoader;
use Simplysmart\Polygon\Localization\PackageText;

/**
 * Domyślny loader strony (bez `simplysmart/wiki`, więc i na produkcji): czyta artefakt wyeksportowany komendą
 * `wiki:export` (`<katalog źródła>/../docs-static/<system>/<strona>.json`, `RenderedPage::toArray()`). Brak pliku —
 * strona jeszcze niewyeksportowana — zwraca zastępczą treść zamiast błędu.
 */
final readonly class StaticPageLoader implements DocumentationPageLoader
{
    private const string DIRECTORY = 'docs-static';

    public function load(DocumentationPage $page): RenderedPage
    {
        $file = $this->artifact($page);

        if (! is_file($file)) {
            return new RenderedPage($page->slug, '<p>' . e(PackageText::get('documentation.not_published')) . '</p>', [], []);
        }

        /** @var array{title: string, html: string, headings: list<array{level: int, id: string, text: string}>, examples: list<string>} $decoded */
        $decoded = json_decode((string) file_get_contents($file), true);

        return RenderedPage::fromArray($decoded);
    }

    private function artifact(DocumentationPage $page): string
    {
        return dirname($page->source->path) . '/' . self::DIRECTORY . '/' . $page->source->system->value . '/' . $page->slug . '.json';
    }
}
