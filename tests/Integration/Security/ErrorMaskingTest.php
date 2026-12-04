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

namespace Simplysmart\Polygon\Tests\Integration\Security;

use Illuminate\Contracts\Config\Repository;
use Illuminate\Support\Facades\Route;
use Simplysmart\Polygon\Security\ErrorMasker;
use Simplysmart\Polygon\Support\PolygonConfig;
use Tests\TestCase;

/**
 * Maskowanie błędów (`polygon.security.mask_errors`, Security\ErrorMasker): statusy z `masked_statuses` wyglądają jak
 * zwykłe 404, inne zostają; bez ustawienia — tylko na produkcji.
 */
class ErrorMaskingTest extends TestCase
{
    private const string PAGE = '/_masked';

    protected function setUp(): void
    {
        parent::setUp();

        Route::get(self::PAGE . '/{status}', static fn(int $status) => abort($status));
    }

    public function test_masked_statuses_look_like_a_missing_page(): void
    {
        config([PolygonConfig::MASK_ERRORS => true]);

        $this->get(self::PAGE . '/403')->assertNotFound();
        $this->get(self::PAGE . '/401')->assertNotFound();
        $this->get(self::PAGE . '/429')->assertNotFound();
        $this->getJson(self::PAGE . '/403')->assertNotFound();
    }

    public function test_other_statuses_stay(): void
    {
        config([PolygonConfig::MASK_ERRORS => true]);

        $this->get(self::PAGE . '/500')->assertStatus(500);
        $this->get(self::PAGE . '/422')->assertStatus(422);
    }

    public function test_masking_can_be_turned_off(): void
    {
        config([PolygonConfig::MASK_ERRORS => false]);

        $this->get(self::PAGE . '/403')->assertForbidden();
    }

    public function test_without_a_setting_only_production_masks(): void
    {
        config([PolygonConfig::MASK_ERRORS => null]);
        $config = $this->app->make(Repository::class);

        $this->get(self::PAGE . '/403')->assertForbidden();
        $this->assertTrue((new ErrorMasker($config, true))->masks(403));
        $this->assertFalse((new ErrorMasker($config, false))->masks(403));
    }
}
