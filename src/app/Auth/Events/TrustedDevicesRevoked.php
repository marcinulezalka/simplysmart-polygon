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

namespace Simplysmart\Polygon\Auth\Events;

use Simplysmart\Polygon\EventLog\SecurityEntry;
use Simplysmart\Polygon\EventLog\SecurityEvent;

/**
 * Zaufane urządzenia konta przestały być zaufane (ręcznie z panelu albo automatycznie).
 */
final readonly class TrustedDevicesRevoked implements SecurityEvent
{
    public function __construct(
        public string $zone,
        public int|string $accountId,
        public int $count,
        public string $cause,
    ) {}

    public function securityEntry(): ?SecurityEntry
    {
        return SecurityEntry::of($this->zone, $this->accountId, 'trusted_devices_revoked', ['count' => $this->count], null);
    }
}
