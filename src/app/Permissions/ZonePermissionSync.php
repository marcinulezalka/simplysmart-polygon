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

use Simplysmart\Polygon\Database\ColumnNames;
use Simplysmart\Polygon\Install\ZoneInstall;
use Simplysmart\Polygon\Models\Permissions\Permission;
use Simplysmart\Polygon\Models\Permissions\Role;
use Spatie\Permission\PermissionRegistrar;

/**
 * Uprawnienia i role strefy dokładnie według plików instalacji (`polygon:permissions:sync`): brakujące zakłada,
 * usunięte miękko przywraca, rolom ustawia uprawnienia z pliku. Wpisy guarda strefy spoza plików tylko raportuje,
 * a z `prune` usuwa miękko (z przypisaniami — da się je przywrócić kolejną synchronizacją po dopisaniu do pliku). Ról
 * wymaganych (RequiredRole) nie usuwa nigdy.
 */
final readonly class ZonePermissionSync
{
    public function __construct(
        private PermissionRegistrar $registrar,
    ) {}

    public function sync(ZoneInstall $zone, bool $prune): ZonePermissionSyncReport
    {
        $report = new ZonePermissionSyncReport($zone->zone, $prune);
        $this->ensure($zone, $report);

        $required = array_column(RequiredRole::cases(), 'value');
        $this->stale(Permission::class, $zone->permissions, $zone->zone, $prune, $report);
        $this->stale(Role::class, [...array_keys($zone->roles), ...$required], $zone->zone, $prune, $report);
        $this->registrar->forgetCachedPermissions();

        return $report;
    }

    /**
     * Zakłada brakujące uprawnienia i role strefy z plików i ustawia rolom uprawnienia z pliku. Z raportem przywraca też
     * wpisy usunięte miękko i zapisuje zmiany; bez raportu (instalacja, Install\ZoneInstaller) usuniętych nie rusza.
     */
    public function ensure(ZoneInstall $zone, ?ZonePermissionSyncReport $report = null): void
    {
        foreach ($zone->permissions as $name) {
            $this->entry(Permission::class, $name, $zone->zone, $report);
        }

        // Spatie szuka uprawnień ról w cache rejestru: nowe uprawnienia muszą być w nim przed syncPermissions().
        $this->registrar->forgetCachedPermissions();

        foreach ($zone->roles as $name => $permissions) {
            $this->entry(Role::class, $name, $zone->zone, $report)->syncPermissions($permissions);
        }
    }

    /**
     * Wpis guarda o tej nazwie (także usunięty, bo nazwa zostaje zajęta); brakujący zakłada aktywny.
     *
     * @template TModel of Permission|Role
     *
     * @param class-string<TModel> $model
     *
     * @return TModel
     */
    private function entry(string $model, string $name, string $guard, ?ZonePermissionSyncReport $report): Permission|Role
    {
        $entry = $model::withTrashed()->where(ColumnNames::NAME, $name)->where(PermissionTables::GUARD_NAME, $guard)->first();

        if ($entry === null) {
            $entry = new $model();
            $entry->forceFill([ColumnNames::NAME => $name, PermissionTables::GUARD_NAME => $guard, ColumnNames::IS_ACTIVE => true])->save();
            if ($report !== null) {
                $report->created[] = $this->label($model, $name);
            }
        } elseif ($report !== null && $entry->trashed()) {
            $entry->restore();
            $report->restored[] = $this->label($model, $name);
        }

        return $entry;
    }

    /**
     * @param class-string<Permission|Role> $model
     * @param list<string> $keep
     */
    private function stale(string $model, array $keep, string $guard, bool $prune, ZonePermissionSyncReport $report): void
    {
        $query = $model::query();
        $query->where(PermissionTables::GUARD_NAME, $guard);
        $query->whereNotIn(ColumnNames::NAME, $keep);
        $query->orderBy(ColumnNames::NAME);

        foreach ($query->get() as $entry) {
            $report->stale[] = $this->label($model, $entry->name);

            if ($prune) {
                $entry->delete();
            }
        }
    }

    /**
     * @param class-string<Permission|Role> $model
     */
    private function label(string $model, string $name): string
    {
        return ($model === Role::class ? 'role:' : 'permission:') . $name;
    }
}
