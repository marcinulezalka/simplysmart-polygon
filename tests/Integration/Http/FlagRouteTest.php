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

namespace Simplysmart\Polygon\Tests\Integration\Http;

use Illuminate\Support\Facades\Blade;
use Simplysmart\Polygon\View\FlagIcons;
use Simplysmart\Polygon\Tests\Integration\Zones\ZoneTestCase;

/**
 * Flagi (`/polygon/flagi/{kod}.svg`, View\FlagIcons): SVG z paczki z długim cache i `nosniff` bez logowania, kod spoza
 * zestawu — flaga neutralna, kod spoza wzoru — 404; `<x-polygon::flag>` z kodem rysuje obrazek, bez kodu nic.
 */
class FlagRouteTest extends ZoneTestCase
{
    public function test_a_flag_is_served_publicly_with_a_long_cache(): void
    {
        $response = $this->get('/polygon/flagi/pl.svg')->assertOk()->assertHeader('Content-Type', 'image/svg+xml')->assertHeader('X-Content-Type-Options', 'nosniff');

        $this->assertStringContainsString('immutable', (string) $response->headers->get('Cache-Control'));
        $this->assertSame((string) file_get_contents(FlagIcons::DIRECTORY . '/pl.svg'), $response->streamedContent());
        $this->assertSame((string) file_get_contents(FlagIcons::DIRECTORY . '/xx.svg'), $this->get('/polygon/flagi/zz.svg')->assertOk()->streamedContent());
        $this->get('/polygon/flagi/gb-eng.svg')->assertOk();
        $this->get('/polygon/flagi/PL.svg')->assertNotFound();
        $this->get('/polygon/flagi/..%2Fpl.svg')->assertNotFound();
    }

    public function test_the_component_renders_an_image_only_with_a_code(): void
    {
        $html = Blade::render('<x-polygon::flag code="de" label="Niemcy" />');

        $this->assertStringContainsString('src="' . route('polygon.flags.show', ['flag' => 'de']) . '"', $html);
        $this->assertStringContainsString('alt="Niemcy" width="20" height="15"', $html);
        $this->assertSame('', trim(Blade::render('<x-polygon::flag :code="null" />')));
    }
}
