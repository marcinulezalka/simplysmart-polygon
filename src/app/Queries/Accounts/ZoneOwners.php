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

namespace Simplysmart\Polygon\Queries\Accounts;

use Simplysmart\Polygon\Auth\AccountKey;
use Simplysmart\Polygon\Database\ColumnNames;
use Simplysmart\Polygon\Models\Organization;
use Simplysmart\Polygon\Models\ZoneAccount;
use Simplysmart\Polygon\Permissions\DefaultOwnerProvisioner;
use Simplysmart\Polygon\Permissions\PermissionTables;
use Simplysmart\Polygon\Zones\ZoneDefinition;

/**
 * Właściciele strefy dla panelu: konta strefy z rolą `owner` (w organizacji albo globalną) z nazwą organizacji, po
 * nazwie konta; także konta wyłączone.
 */
final readonly class ZoneOwners
{
    /**
     * @return list<array{account: ZoneAccount, organization: ?string}>
     */
    public function of(ZoneDefinition $zone): array
    {
        if ($zone->model === null) {
            return [];
        }

        $model = $zone->accountModel();
        $sample = new $model();
        $roles = PermissionTables::MODEL_HAS_ROLES;
        $assignments = $sample->getConnection()->table($roles);
        $assignments->join(PermissionTables::ROLES, PermissionTables::ROLES . '.' . ColumnNames::ID, '=', $roles . '.' . PermissionTables::ROLE_FOREIGN_KEY);
        $assignments->where($roles . '.' . PermissionTables::MODEL_TYPE, $sample->getMorphClass());
        $assignments->where(PermissionTables::ROLES . '.' . ColumnNames::NAME, DefaultOwnerProvisioner::ROLE);
        $assignments->select([$roles . '.' . PermissionTables::MODEL_ID . ' as account_id', $roles . '.' . PermissionTables::TEAM_FOREIGN_KEY . ' as organization_id']);
        $pairs = [];

        foreach ($assignments->get() as $row) {
            $vars = get_object_vars($row);
            $accountId = $vars['account_id'] ?? null;
            $organizationId = $vars['organization_id'] ?? null;

            if (is_int($accountId) || is_string($accountId)) {
                $pairs[] = [(string) $accountId, is_int($organizationId) || is_string($organizationId) ? (int) $organizationId : null];
            }
        }

        if ($pairs === []) {
            return [];
        }

        $accounts = $model::query()->whereKey(array_unique(array_column($pairs, 0)))->get()->keyBy(static fn(ZoneAccount $account): string => (string) AccountKey::of($account));
        $organizations = Organization::query()->whereKey(array_filter(array_column($pairs, 1)))->pluck(ColumnNames::NAME, ColumnNames::ID)->all();
        $owners = [];

        foreach ($pairs as [$accountId, $organizationId]) {
            $account = $accounts->get($accountId);

            if ($account !== null) {
                $name = $organizationId !== null ? ($organizations[$organizationId] ?? null) : null;
                $owners[] = ['account' => $account, 'organization' => is_string($name) ? $name : null];
            }
        }

        usort($owners, static fn(array $a, array $b): int => [$a['account']->displayName(), $a['organization'] ?? ''] <=> [$b['account']->displayName(), $b['organization'] ?? '']);

        return $owners;
    }
}
