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

namespace Simplysmart\Polygon\Tasks;

use Illuminate\Contracts\Auth\Authenticatable;
use LogicException;
use Simplysmart\Polygon\Auth\AccountKey;
use Simplysmart\Polygon\Zones\ZoneDefinition;

/**
 * Właściciel listy zadań: strefa i identyfikator konta w tabeli kont tej strefy (Models\AccountTask: `zone`,
 * `account_id`) — konta różnych stref mają osobne listy, nawet przy tym samym numerze.
 */
final readonly class TaskOwner
{
    public function __construct(
        public string $zone,
        public int $accountId,
    ) {}

    /**
     * @throws LogicException Gdy konto nie ma identyfikatora liczbowego.
     */
    public static function of(ZoneDefinition $zone, Authenticatable $account): self
    {
        $key = AccountKey::of($account);

        return new self($zone->name, is_int($key) ? $key : throw new LogicException('Account tasks need an integer account identifier.'));
    }
}
