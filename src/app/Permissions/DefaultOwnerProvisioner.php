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

namespace Simplysmart\Polygon\Permissions;

use Illuminate\Contracts\Events\Dispatcher;
use Illuminate\Database\ConnectionInterface;
use Simplysmart\Polygon\Auth\AccountActor;
use Simplysmart\Polygon\Auth\AccountKey;
use Simplysmart\Polygon\Auth\CreateZoneAccount;
use Simplysmart\Polygon\Contracts\ZoneOwnerProvisioner;
use Simplysmart\Polygon\Contracts\ZoneRegistry;
use Simplysmart\Polygon\Models\Organization;
use Simplysmart\Polygon\Models\ZoneAccount;
use Simplysmart\Polygon\Organizations\OrganizationMembership;
use Simplysmart\Polygon\Permissions\Events\ZoneRoleChanged;
use Simplysmart\Polygon\Queries\Accounts\ZoneAccounts;
use Spatie\Permission\Exceptions\RoleDoesNotExist;

/**
 * Właściciel strefy z kontem Models\ZoneAccount: konto o tym adresie albo nowe (aktywne, bez PIN-u), członkostwo
 * w organizacji i rola `owner` w niej; bez organizacji — rola globalna, o ile strefa nie pracuje w kontekstach
 * organizacji (ZoneDefinition::$roleContexts). Nadanie roli trafia do dziennika bezpieczeństwa konta
 * (Events\ZoneRoleChanged z aktorem). Paczka strefy rejestruje go w providerze:
 * `$provisioners->addDefault('shop')`.
 */
final readonly class DefaultOwnerProvisioner implements ZoneOwnerProvisioner
{
    public const string ROLE = 'owner';

    public function __construct(
        private string $zone,
        private ZoneRegistry $zones,
        private ZoneAccounts $accounts,
        private CreateZoneAccount $create,
        private OrganizationMembership $membership,
        private OrganizationRoles $roles,
        private ConnectionInterface $db,
        private Dispatcher $events,
    ) {}

    public function zone(): string
    {
        return $this->zone;
    }

    public function provisionOwner(OwnerData $owner, ?Organization $organization = null, ?AccountActor $actor = null): ZoneAccount
    {
        $zone = $this->zones->get($this->zone);

        if ($organization === null && $zone->roleContexts) {
            throw OwnerProvisioningRejected::organizationRequired($zone->name);
        }

        try {
            $account = $this->db->transaction(function () use ($zone, $owner, $organization): ZoneAccount {
                $account = $this->accounts->findByEmail($zone, $owner->email) ?? $this->create->handle($zone, $owner->name, $owner->email);

                if ($organization !== null) {
                    $this->membership->add($account, $organization);
                    $this->roles->assignIn($account, [self::ROLE], $organization);
                } else {
                    $this->roles->assign($account, [self::ROLE], null);
                }

                return $account;
            });
        } catch (RoleDoesNotExist) {
            throw OwnerProvisioningRejected::missingRole($zone->name);
        }

        $this->events->dispatch(new ZoneRoleChanged($zone->name, AccountKey::of($account), self::ROLE, $organization?->id, true, $actor));

        return $account;
    }
}
