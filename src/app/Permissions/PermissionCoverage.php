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

use Simplysmart\Polygon\Models\ZoneAccount;

/**
 * Czy konto ma w organizacji (null — role globalne) wszystkie podane uprawnienia, ze wszystkich swoich ról (bez
 * zawężenia do aktywnej roli). Podstawa ochrony przed eskalacją: nie nada się roli ani nie zmieni konta, które może
 * więcej niż nadający.
 */
final readonly class PermissionCoverage
{
    public function __construct(
        private OrganizationRoles $roles,
        private ActiveRole $activeRole,
    ) {}

    /**
     * @param iterable<mixed> $permissions Nazwy uprawnień guarda konta.
     */
    public function covers(ZoneAccount $account, string $guard, iterable $permissions, ?int $organizationId): bool
    {
        return $this->activeRole->bypass(fn(): bool => $this->roles->within($account, $organizationId, static function () use ($account, $guard, $permissions): bool {
            foreach ($permissions as $permission) {
                if (! is_string($permission) || ! $account->checkPermissionTo($permission, $guard)) {
                    return false;
                }
            }

            return true;
        }));
    }

    /**
     * Wszystkie uprawnienia konta w organizacji (z ról i bezpośrednie).
     *
     * @return list<string>
     */
    public function of(ZoneAccount $account, ?int $organizationId): array
    {
        return $this->activeRole->bypass(fn(): array => $this->roles->within($account, $organizationId, static function () use ($account): array {
            $names = $account->getAllPermissions()->pluck('name')->all();

            return array_values(array_filter($names, is_string(...)));
        }));
    }
}
