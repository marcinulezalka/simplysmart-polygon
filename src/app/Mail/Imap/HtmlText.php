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

namespace Simplysmart\Polygon\Mail\Imap;

/**
 * Treść HTML wiadomości jako czysty tekst: bez `<script>`, `<style>` i `<head>`, akapity i `<br>` jako nowe linie,
 * bez znaczników i encji, z uporządkowanymi pustymi liniami. Wynik nie zawiera HTML, więc wyświetlony (escapowany
 * przez Blade) nie może wykonać skryptu.
 */
final class HtmlText
{
    public static function from(string $html): string
    {
        $text = (string) preg_replace('#<(script|style|head)\b[^>]*>.*?</\1\s*>#is', '', $html);
        $text = (string) preg_replace('#<br\s*/?>|</(p|div|li|tr|h[1-6])\s*>#i', "\n", $text);
        $text = html_entity_decode(strip_tags($text), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $text = (string) preg_replace("/[ \t\x{00A0}]+/u", ' ', $text);
        $text = (string) preg_replace("/ *\n */", "\n", $text);

        return trim((string) preg_replace("/\n{3,}/", "\n\n", $text));
    }
}
