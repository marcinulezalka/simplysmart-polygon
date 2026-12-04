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

namespace Simplysmart\Polygon\Organizations;

use Illuminate\Contracts\Events\Dispatcher;
use Simplysmart\Polygon\Auth\AccessRevocationReason;
use Simplysmart\Polygon\Auth\AccountActor;
use Simplysmart\Polygon\Auth\AccountKey;
use Simplysmart\Polygon\Auth\RevokeAccountAccess;
use Simplysmart\Polygon\Models\Organization;
use Simplysmart\Polygon\Models\ZoneAccount;
use Simplysmart\Polygon\Permissions\Events\ZoneRoleChanged;
use Simplysmart\Polygon\Permissions\OrganizationRoles;
use Simplysmart\Polygon\Zones\AccountZone;

/**
 * Członkowie organizacji zmieniani przez administratora panelu (konta dowolnej strefy): dołączenie istniejącego konta
 * i odłączenie razem z jego rolami w tej organizacji — każda odebrana rola trafia do dziennika bezpieczeństwa konta
 * z aktorem, a sesje konta są unieważniane (uprawnienia maleją). Organizacji operatora (hero) nie zmienia: jej członków
 * wyznacza rola hero (OrganizationMembership::joinHeroOrganization()).
 */
final readonly class OrganizationMemberChanges
{
    public function __construct(
        private OrganizationMembership $membership,
        private OrganizationRoles $roles,
        private AccountZone $zones,
        private RevokeAccountAccess $revoke,
        private Dispatcher $events,
    ) {}

    /**
     * @throws OrganizationChangeRejected Organizacja operatora albo wyłączona.
     */
    public function join(ZoneAccount $account, Organization $organization): void
    {
        $this->ensureChangeable($organization);

        if ($organization->is_active !== true) {
            throw OrganizationChangeRejected::because('members join only active organizations.');
        }

        $this->membership->add($account, $organization);
    }

    /**
     * @throws OrganizationChangeRejected Organizacja operatora.
     */
    public function leave(ZoneAccount $account, Organization $organization, ?AccountActor $actor = null): void
    {
        $this->ensureChangeable($organization);
        $roles = $this->roles->names($account, $organization->id);

        if ($roles !== []) {
            $this->roles->within($account, $organization->id, static fn(): ZoneAccount => $account->syncRoles([]));
        }

        $this->membership->remove($account, $organization);

        if ($roles === []) {
            return;
        }

        $zone = $this->zones->of($account);

        foreach ($roles as $role) {
            $this->events->dispatch(new ZoneRoleChanged($zone->name, AccountKey::of($account), $role, $organization->id, false, $actor));
        }

        $this->revoke->handle($zone, $account, AccessRevocationReason::PermissionsReduced, $actor);
    }

    private function ensureChangeable(Organization $organization): void
    {
        if ($organization->isHero()) {
            throw OrganizationChangeRejected::because('the operator organization members follow the hero role.');
        }
    }
}
