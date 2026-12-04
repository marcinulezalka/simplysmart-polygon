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

namespace Simplysmart\Polygon\Queries\Organizations;

use Carbon\CarbonImmutable;
use Simplysmart\Polygon\Database\ColumnNames;
use Simplysmart\Polygon\Models\Organization;
use Simplysmart\Polygon\Models\OrganizationMember;
use Simplysmart\Polygon\Models\ZoneAccount;
use Simplysmart\Polygon\Permissions\OrganizationRoles;
use Simplysmart\Polygon\Zones\AccountZone;
use Simplysmart\Polygon\Zones\ZoneDefinition;

/**
 * Członkowie organizacji dla panelu: konta wszystkich stref (z kontami usuniętymi miękko) ze strefą, rolami w tej
 * organizacji (klucze ról, posortowane) i datą dołączenia, po nazwie; członek po strefie i tokenie konta. Członkostwo kont
 * spoza modeli stref jest pomijane.
 */
final readonly class OrganizationMembers
{
    public function __construct(
        private AccountZone $zones,
        private OrganizationRoles $roles,
    ) {}

    /**
     * @return list<array{zone: ZoneDefinition, account: ZoneAccount, roles: list<string>, since: ?CarbonImmutable}>
     */
    public function of(Organization $organization): array
    {
        $query = OrganizationMember::query();
        $query->where(Organization::FOREIGN_KEY, $organization->id);
        $query->with([OrganizationMember::MEMBER_MORPH => static function ($relation): void {
            $relation->withoutGlobalScopes();
        }]);
        $members = [];

        foreach ($query->get() as $member) {
            $account = $member->getRelation(OrganizationMember::MEMBER_MORPH);

            if (! $account instanceof ZoneAccount) {
                continue;
            }

            $since = $member->getAttribute(ColumnNames::CREATED_AT);
            $members[] = [
                'zone' => $this->zones->of($account),
                'account' => $account,
                'roles' => $this->roles->names($account, $organization->id),
                'since' => $since instanceof \DateTimeInterface ? CarbonImmutable::instance($since) : null,
            ];
        }

        usort($members, static fn(array $a, array $b): int => [$a['account']->displayName(), $a['zone']->name] <=> [$b['account']->displayName(), $b['zone']->name]);

        return $members;
    }

    /**
     * Członek organizacji ze strefy `$zone` o tokenie konta `$token` albo null.
     *
     * @return array{zone: ZoneDefinition, account: ZoneAccount, roles: list<string>, since: ?CarbonImmutable}|null
     */
    public function find(Organization $organization, ZoneDefinition $zone, string $token): ?array
    {
        foreach ($this->of($organization) as $member) {
            if ($member['zone']->name === $zone->name && $member['account']->token === $token) {
                return $member;
            }
        }

        return null;
    }
}
