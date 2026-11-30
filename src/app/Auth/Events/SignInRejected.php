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
use Simplysmart\Polygon\Contracts\SignInAccount;

/**
 * Błędny PIN istniejącego konta.
 */
final readonly class SignInRejected implements SecurityEvent
{
    public function __construct(
        public string $zone,
        public SignInAccount $account,
        public int $failedAttempts,
        public ?string $ip,
    ) {}

    public function securityEntry(): ?SecurityEntry
    {
        return SecurityEntry::of($this->zone, $this->account->getAuthIdentifier(), 'sign_in_rejected', ['attempts' => $this->failedAttempts], $this->ip);
    }
}
