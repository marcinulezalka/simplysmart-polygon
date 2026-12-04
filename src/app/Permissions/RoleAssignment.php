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
use Simplysmart\Polygon\Auth\AccessRevocationReason;
use Simplysmart\Polygon\Auth\AccountActor;
use Simplysmart\Polygon\Auth\AccountKey;
use Simplysmart\Polygon\Auth\RevokeAccountAccess;
use Simplysmart\Polygon\Database\ColumnNames;
use Simplysmart\Polygon\Models\Permissions\Role;
use Simplysmart\Polygon\Models\ZoneAccount;
use Simplysmart\Polygon\Organizations\OrganizationMembership;
use Simplysmart\Polygon\Permissions\Events\ZoneRoleChanged;
use Simplysmart\Polygon\Zones\AccountZone;

/**
 * Nadawanie i odbieranie ról konta strefy przez inne konto tej strefy (panel), bez eskalacji uprawnień: nadający nie
 * zmienia własnych ról, a wszystkie uprawnienia roli ma sam w tej samej organizacji (null — role globalne, np. konta
 * panelu `polygon`). Rola hero ma wszystkie uprawnienia, więc nada ją tylko konto z kompletem. Nadanie roli hero
 * dołącza konto do organizacji hero; odebranie roli unieważnia sesje konta (uprawnienia maleją). Każda zmiana trafia
 * do dziennika bezpieczeństwa konta (Events\ZoneRoleChanged).
 */
final readonly class RoleAssignment
{
    public function __construct(
        private AccountZone $zones,
        private OrganizationRoles $roles,
        private PermissionCoverage $coverage,
        private OrganizationMembership $membership,
        private RevokeAccountAccess $revoke,
        private Dispatcher $events,
    ) {}

    /**
     * @throws RoleAssignmentDenied
     */
    public function assign(ZoneAccount $assigner, ZoneAccount $account, string $role, ?int $organizationId = null): void
    {
        $this->authorize($assigner, $account, $role, $organizationId);
        $this->roles->assign($account, [$role], $organizationId);

        if ($organizationId === null) {
            $this->membership->joinHeroOrganization($account, [$role]);
        }

        $this->events->dispatch(new ZoneRoleChanged($this->zones->of($account)->name, AccountKey::of($account), $role, $organizationId, true, $this->actor($assigner)));
    }

    /**
     * @throws RoleAssignmentDenied
     */
    public function revoke(ZoneAccount $assigner, ZoneAccount $account, string $role, ?int $organizationId = null): void
    {
        $definition = $this->authorize($assigner, $account, $role, $organizationId);
        $this->roles->within($account, $organizationId, static fn(): ZoneAccount => $account->removeRole($definition));

        $zone = $this->zones->of($account);
        $actor = $this->actor($assigner);
        $this->events->dispatch(new ZoneRoleChanged($zone->name, AccountKey::of($account), $role, $organizationId, false, $actor));
        $this->revoke->handle($zone, $account, AccessRevocationReason::PermissionsReduced, $actor);
    }

    /**
     * Role, które nadający może nadać i odebrać: role strefy (globalne albo organizacji), których uprawnienia ma.
     *
     * @return list<string>
     */
    public function assignable(ZoneAccount $assigner, ?int $organizationId = null): array
    {
        $guard = $this->zones->of($assigner)->guard;

        return array_values(array_map(
            static fn(Role $role): string => $role->name,
            array_filter($this->definitions($guard, $organizationId), fn(Role $role): bool => $this->coverage->covers($assigner, $guard, $role->permissions()->pluck(ColumnNames::NAME), $organizationId)),
        ));
    }

    /**
     * @throws RoleAssignmentDenied
     */
    private function authorize(ZoneAccount $assigner, ZoneAccount $account, string $role, ?int $organizationId): Role
    {
        $zone = $this->zones->of($account);

        if ($this->zones->of($assigner)->name !== $zone->name) {
            throw RoleAssignmentDenied::because('the assigner belongs to another zone.');
        }

        if ($assigner->is($account)) {
            throw RoleAssignmentDenied::because('accounts do not change their own roles.');
        }

        $definition = array_find($this->definitions($zone->guard, $organizationId), static fn(Role $candidate): bool => $candidate->name === $role)
            ?? throw RoleAssignmentDenied::because("the role [{$role}] does not exist in zone [{$zone->name}].");

        if (! $this->coverage->covers($assigner, $zone->guard, $definition->permissions()->pluck(ColumnNames::NAME), $organizationId)) {
            throw RoleAssignmentDenied::because("the role [{$role}] grants more than the assigner has.");
        }

        return $definition;
    }

    /**
     * Role guarda: globalne i — dla organizacji — także jej własne, w kolejności założenia.
     *
     * @return list<Role>
     */
    private function definitions(string $guard, ?int $organizationId): array
    {
        $query = Role::query();
        $query->where(PermissionTables::GUARD_NAME, $guard);
        $query->where(static function ($teams) use ($organizationId): void {
            $teams->whereNull(PermissionTables::TEAM_FOREIGN_KEY);

            if ($organizationId !== null) {
                $teams->orWhere(PermissionTables::TEAM_FOREIGN_KEY, $organizationId);
            }
        });
        $query->orderBy(ColumnNames::ID);

        return array_values($query->get()->all());
    }

    private function actor(ZoneAccount $assigner): AccountActor
    {
        return AccountActor::of($this->zones->of($assigner), $assigner);
    }
}
