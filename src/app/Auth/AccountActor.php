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

namespace Simplysmart\Polygon\Auth;

use Illuminate\Contracts\Auth\Authenticatable;
use Simplysmart\Polygon\Zones\ZoneDefinition;

/**
 * Kto wykonał akcję (zdarzenia, np. Events\RecordStatusChanged): konto ze swoją strefą (guard, np. `polygon`); brak aktora (null) to system lub konsola.
 */
final readonly class AccountActor
{
    public function __construct(
        public string $zone,
        public int|string $accountId,
    ) {}

    public static function of(ZoneDefinition $zone, Authenticatable $account): self
    {
        return new self($zone->name, AccountKey::of($account));
    }

    /**
     * @return array{zone: string, account_id: int|string}
     */
    public function toLogContext(): array
    {
        return ['zone' => $this->zone, 'account_id' => $this->accountId];
    }
}
