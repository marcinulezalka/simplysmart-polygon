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

namespace Simplysmart\Polygon\Legal;

use Illuminate\Support\Str;
use Simplysmart\Polygon\View\RichText;

/**
 * Treść dokumentu prawnego na stronę publiczną: Markdown do HTML-a jak w edytorze (View\RichText — surowy HTML z treści
 * jest neutralizowany, niebezpieczne odnośniki blokowane), nagłówki sekcji (`##`) z identyfikatorami i spis treści
 * z nich.
 */
final class LegalDocumentHtml
{
    private const string SECTION_PATTERN = '~<h2>(.*?)</h2>~s';

    /**
     * HTML treści z identyfikatorami nagłówków `##` (z ich tekstu, unikalne; bez liter i cyfr — `sekcja-<n>`) i spis
     * treści w kolejności nagłówków.
     *
     * @return array{html: string, toc: list<array{id: string, label: string}>}
     */
    public static function render(string $markdown): array
    {
        $toc = [];
        $html = (string) preg_replace_callback(self::SECTION_PATTERN, static function (array $match) use (&$toc): string {
            $label = trim(html_entity_decode(strip_tags($match[1]), ENT_QUOTES | ENT_HTML5));
            $base = Str::slug($label);
            $base = $base !== '' ? $base : 'sekcja-' . (count($toc) + 1);
            $ids = array_column($toc, 'id');
            $id = $base;

            for ($suffix = 2; in_array($id, $ids, true); $suffix++) {
                $id = $base . '-' . $suffix;
            }

            $toc[] = ['id' => $id, 'label' => $label];

            return '<h2 id="' . $id . '">' . $match[1] . '</h2>';
        }, RichText::html($markdown));

        return ['html' => $html, 'toc' => $toc];
    }
}
