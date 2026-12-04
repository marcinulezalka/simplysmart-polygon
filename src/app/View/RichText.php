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

namespace Simplysmart\Polygon\View;

use League\CommonMark\GithubFlavoredMarkdownConverter;

/**
 * Treść sformatowana zapisana w Markdown (dokumenty prawne, opisy) jako bezpieczny HTML: surowy HTML z treści jest
 * zamieniany na tekst, a odnośniki `javascript:`, `data:` i podobne są pomijane. Ten sam HTML dostaje edytor
 * `<x-polygon::rich-text>` i strona, która treść wyświetla.
 */
final class RichText
{
    private static ?GithubFlavoredMarkdownConverter $converter = null;

    public static function html(string $markdown): string
    {
        if (trim($markdown) === '') {
            return '';
        }

        self::$converter ??= new GithubFlavoredMarkdownConverter(['html_input' => 'escape', 'allow_unsafe_links' => false]);

        return self::$converter->convert($markdown)->getContent();
    }
}
