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
 * Konto wylogowało się ze strefy (null = sesja bez konta).
 */
final readonly class SignedOut implements SecurityEvent
{
    public function __construct(
        public string $zone,
        public int|string|null $accountId,
    ) {}

    public function securityEntry(): ?SecurityEntry
    {
        return SecurityEntry::of($this->zone, $this->accountId, 'signed_out', [], null);
    }
}
