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

namespace Simplysmart\Polygon\Tests\Integration\RichText;

use Illuminate\Support\Facades\Blade;
use Simplysmart\Polygon\View\RichText;
use Tests\TestCase;

/**
 * Edytor treści `<x-polygon::rich-text>`: pole z Markdown (bez JS) i ukryte do włączenia przez skrypt pasek i pole edycji
 * z treścią jako HTML; HTML z treści i niebezpieczne odnośniki nie przechodzą.
 */
class RichTextComponentTest extends TestCase
{
    public function test_it_renders_the_markdown_field_and_the_hidden_editor(): void
    {
        $this->app->setLocale('pl');
        $html = Blade::render('<x-polygon::rich-text id="body" name="body[pl]" label="Treść" :value="$value" hint="Pomoc" />', ['value' => "## Cel\n\nDane **chronimy**."]);

        $this->assertStringContainsString('<label class="pg-rich-text__label" id="body-label" for="body">Treść</label>', $html);
        $this->assertMatchesRegularExpression('/<textarea class="pg-rich-text__source" id="body" name="body\[pl\]" rows="14"\s+aria-describedby="body-hint"\s*>## Cel/', $html);
        $this->assertMatchesRegularExpression('/role="toolbar" aria-label="Formatowanie tekstu" aria-controls="body-editor" hidden>/', $html);
        $this->assertStringContainsString('<div class="pg-rich-text__editor" id="body-editor" hidden><h2>Cel</h2>', $html);
        $this->assertStringContainsString('<p>Dane <strong>chronimy</strong>.</p>', $html);
        $this->assertSame(8, substr_count($html, 'aria-pressed="false"'));
        $this->assertStringContainsString('aria-label="Wstaw odnośnik (Ctrl+K)"', $html);
    }

    public function test_html_and_unsafe_links_from_the_content_are_not_rendered(): void
    {
        $html = RichText::html("<script>alert(1)</script>\n\n[klik](javascript:alert(1)) [strona](https://example.com)");

        $this->assertStringNotContainsString('<script>', $html);
        $this->assertStringContainsString('&lt;script&gt;', $html);
        $this->assertStringNotContainsString('javascript:', $html);
        $this->assertStringContainsString('<a href="https://example.com">strona</a>', $html);
        $this->assertSame('', RichText::html("  \n"));
    }
}
