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

namespace Simplysmart\Polygon\Tests\Integration\Prelaunch;

use Simplysmart\Polygon\Http\Controllers\Articles\ListArticlesController;
use Simplysmart\Polygon\Support\PolygonConfig;
use Tests\TestCase;

/**
 * Wdrożenie bez publicznej witryny Polygon (`POLYGON_PUBLIC_SITE` wyłączone — każde poza simplysmart.pl): wejście
 * `/polygon` prowadzi do logowania panelu, a zapis ze strony startowej, jej polityki i artykuły zwracają 404.
 */
class PublicSiteTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config([PolygonConfig::PUBLIC_SITE => false]);
    }

    public function test_the_zone_entry_leads_to_the_panel_sign_in(): void
    {
        $this->get(route('polygon.home'))->assertRedirect(route('polygon.auth.login'));
    }

    public function test_the_public_pages_are_not_found(): void
    {
        $this->get(route('polygon.privacy'))->assertNotFound();
        $this->get(route('polygon.cookies'))->assertNotFound();
        $this->get(route(ListArticlesController::INDEX_ROUTE))->assertNotFound();
        $this->post(route('polygon.prelaunch.sign-up'), ['email' => 'jan@example.com'])->assertNotFound();
    }
}
