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

namespace Simplysmart\Polygon\Tests\Integration\Panel;

use Simplysmart\Polygon\Auth\CreateZoneAccount;
use Simplysmart\Polygon\Contracts\ZoneRegistry;
use Simplysmart\Polygon\Models\PolygonAccount;
use Simplysmart\Polygon\Models\ZoneAccount;

/**
 * Konta strefy `polygon` w testach panelu: konto wsparcia założone przez instalator (wszystkie uprawnienia) i nowe konto
 * z wybranymi rolami (domyślnie bez ról).
 */
trait PanelAccounts
{
    protected function support(): PolygonAccount
    {
        return PolygonAccount::query()->get()->sole(static fn(PolygonAccount $account): bool => $account->emailAddress() === 'support@simplysmart.pl');
    }

    /**
     * @param list<string> $roles
     */
    protected function polygonAccount(string $name = 'Gość', string $email = 'guest@example.com', array $roles = []): ZoneAccount
    {
        return $this->app->make(CreateZoneAccount::class)->handle($this->app->make(ZoneRegistry::class)->get('polygon'), $name, $email, $roles);
    }
}
