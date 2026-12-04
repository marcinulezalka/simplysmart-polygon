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

namespace Simplysmart\Polygon\Permissions\Events;

use Simplysmart\Polygon\Auth\AccountActor;
use Simplysmart\Polygon\EventLog\SecurityEntry;
use Simplysmart\Polygon\EventLog\SecurityEvent;

/**
 * Konto dostało albo straciło rolę (Permissions\RoleAssignment) — wpis w dzienniku bezpieczeństwa konta (`role_assigned`
 * albo `role_revoked`) z rolą, organizacją i aktorem.
 */
final readonly class ZoneRoleChanged implements SecurityEvent
{
    public function __construct(
        public string $zone,
        public int|string $accountId,
        public string $role,
        public ?int $organizationId,
        public bool $assigned,
        public ?AccountActor $actor = null,
    ) {}

    public function securityEntry(): SecurityEntry
    {
        return new SecurityEntry($this->zone, $this->accountId, $this->assigned ? 'role_assigned' : 'role_revoked', [
            'role' => $this->role,
            'organization_id' => $this->organizationId,
            'actor_zone' => $this->actor?->zone,
            'actor_id' => $this->actor?->accountId,
        ]);
    }
}
