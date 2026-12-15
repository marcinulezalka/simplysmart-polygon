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

namespace Simplysmart\Polygon\Auth\Devices;

use Simplysmart\Polygon\Contracts\CurrentAccount;
use Simplysmart\Polygon\Contracts\CurrentOrganization;
use Simplysmart\Polygon\Contracts\CurrentZone;
use Simplysmart\Polygon\Models\ZoneAccount;
use Simplysmart\Polygon\Permissions\RoutePermissions;

/**
 * Kto zatwierdza urządzenia peryferyjne: konto z uprawnieniem `peripherals.approve` w guardzie bieżącej strefy
 * (rolę liczy bieżąca organizacja — w strefie paczki np. właściciel, w strefie polygon hero; przypisanie do ról w plikach
 * instalacji), i tylko urządzenia zgłoszone w organizacji jego bieżącego kontekstu.
 */
final readonly class PeripheralApproval
{
    public const string PERMISSION = 'peripherals.approve';

    public function __construct(
        private CurrentZone $zone,
        private CurrentAccount $account,
        private CurrentOrganization $organization,
    ) {}

    public function allowed(): bool
    {
        $account = $this->account->get();

        return $account instanceof ZoneAccount && RoutePermissions::grants($account, $this->zone->get()->guard, [self::PERMISSION]);
    }

    /**
     * Organizacja, w której bieżące konto zatwierdza (null — konto bez organizacji).
     */
    public function organizationId(): ?int
    {
        return $this->organization->id();
    }

    public function covers(TrustedPeripheralRecord $peripheral): bool
    {
        return $this->allowed() && $peripheral->organizationId === $this->organizationId();
    }
}
