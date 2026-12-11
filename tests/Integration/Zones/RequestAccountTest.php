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

namespace Simplysmart\Polygon\Tests\Integration\Zones;

use Simplysmart\Polygon\Contracts\CurrentAccount;
use Simplysmart\Polygon\Contracts\CurrentZone;
use Simplysmart\Polygon\Contracts\ZoneRegistry;
use Simplysmart\Polygon\Tests\Fixtures\Zones\AlphaAccount;
use Simplysmart\Polygon\Tests\Fixtures\Zones\BetaAccount;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;

/**
 * Zawężenie konta strefy do modelu danej klasy (CurrentAccount::requireOf) — konto innej klasy i gość dostają 403.
 */
class RequestAccountTest extends ZoneTestCase
{
    public function test_require_of_returns_the_account_of_the_given_class(): void
    {
        $account = $this->account(AlphaAccount::class);
        $this->actingAs($account, 'alpha');

        $this->assertTrue($this->currentAccountInAlpha()->requireOf(AlphaAccount::class)->is($account));
    }

    public function test_require_of_denies_an_account_of_another_class(): void
    {
        $this->actingAs($this->account(AlphaAccount::class), 'alpha');

        $this->expectException(AccessDeniedHttpException::class);

        $this->currentAccountInAlpha()->requireOf(BetaAccount::class);
    }

    public function test_require_of_denies_a_guest(): void
    {
        $this->expectException(AccessDeniedHttpException::class);

        $this->currentAccountInAlpha()->requireOf(AlphaAccount::class);
    }

    private function currentAccountInAlpha(): CurrentAccount
    {
        $this->app->make(CurrentZone::class)->set($this->app->make(ZoneRegistry::class)->get('alpha'));

        return $this->app->make(CurrentAccount::class);
    }
}
