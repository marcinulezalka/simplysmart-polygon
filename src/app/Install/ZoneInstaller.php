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

namespace Simplysmart\Polygon\Install;

use Simplysmart\Polygon\Auth\CreateZoneAccount;
use Simplysmart\Polygon\Contracts\ZoneRegistry;
use Simplysmart\Polygon\Database\IdSlots;
use Simplysmart\Polygon\Models\Organization;
use Simplysmart\Polygon\Models\ZoneAccount;
use Simplysmart\Polygon\Organizations\DefaultOrganization;
use Simplysmart\Polygon\Organizations\OrganizationMembership;
use Simplysmart\Polygon\Permissions\OrganizationRoles;
use Simplysmart\Polygon\Permissions\ZonePermissionSync;
use Simplysmart\Polygon\Queries\Accounts\ZoneAccounts;

/**
 * Zakłada jedną strefę z połączonych plików instalacji: brakujące uprawnienia i role guarda strefy (role dostają
 * dokładnie uprawnienia z pliku; Permissions\ZonePermissionSync::ensure()) oraz konta startowe (tylko brakujące, modelem strefy przez Auth\CreateZoneAccount;
 * losowe id z puli seederów przy `"id": "random"`), dopisując im role i członkostwa organizacji z pliku (konto z rolą
 * hero zostaje też członkiem organizacji hero): role globalne (InstallAccount::globalRoles()) i role w każdej
 * organizacji konta (InstallAccount::rolesIn(), zespół spatie = organizacja). Uprawnień, ról i członkostw spoza plików
 * nie usuwa. Atrybuty konta z pliku (`attributes`) trafiają do jego `json_attributes` (InstallAttributes) — także
 * istniejącego. Działa w transakcji instalatora (Installer).
 */
final readonly class ZoneInstaller
{
    public function __construct(
        private ZoneRegistry $zones,
        private CreateZoneAccount $accounts,
        private ZoneAccounts $zoneAccounts,
        private IdSlots $slots,
        private ZonePermissionSync $permissionSync,
        private OrganizationMembership $membership,
        private OrganizationRoles $roles,
        private InstallAttributes $attributes,
        private DefaultOrganization $default,
    ) {}

    /**
     * @param array<string, Organization> $installed Organizacje z plików (klucz => organizacja, OrganizationInstaller).
     */
    public function install(ZoneInstall $zone, InstallReport $report, array $installed): void
    {
        $this->permissionSync->ensure($zone);

        $definition = $this->zones->get($zone->zone);
        $model = $definition->accountModel();

        foreach ($zone->accounts as $account) {
            $existing = $this->zoneAccounts->findByEmail($definition, $account->email);

            if ($existing === null) {
                $id = $account->randomId ? $this->slots->random((new $model())->getTable()) : null;
                $created = $this->accounts->handle($definition, $account->name, $account->email, $account->globalRoles(), $id);
                $this->joinOrganizations($created, $account, $installed);
                $this->attributes->merge($created, $account->attributes);
                $report->created[] = $account->email;

                continue;
            }

            $this->roles->assign($existing, $account->globalRoles(), null);
            $this->membership->joinHeroOrganization($existing, $account->globalRoles());
            $this->joinOrganizations($existing, $account, $installed);
            $this->attributes->merge($existing, $account->attributes);
            $report->kept[] = $account->email;
        }
    }

    /**
     * Konto staje się członkiem (personelem) organizacji z pliku i dostaje w każdej z nich swoje role; członkostw i ról
     * spoza plików instalacja nie odbiera. Domyślna organizacja z pliku (`defaults.organization`) trafia do konta tylko,
     * gdy nie ma jeszcze własnej — wybór zapisany przez osobę zostaje przy kolejnych instalacjach.
     *
     * @param array<string, Organization> $installed
     */
    private function joinOrganizations(ZoneAccount $account, InstallAccount $definition, array $installed): void
    {
        foreach ($definition->organizations as $key) {
            $organization = $installed[$key];
            $this->membership->add($account, $organization);
            $this->roles->assignIn($account, $definition->rolesIn($key), $organization);
        }

        if ($definition->defaultOrganization !== null && $this->default->id($account) === null) {
            $this->default->save($account, $installed[$definition->defaultOrganization]);
        }
    }
}
