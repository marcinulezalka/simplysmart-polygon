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
use Simplysmart\Polygon\Zones\AccountZone;

/**
 * Członkowie organizacji dla panelu: konta wszystkich stref (z kontami usuniętymi miękko) ze strefą i datą dołączenia,
 * po nazwie. Członkostwo kont spoza modeli stref jest pomijane.
 */
final readonly class OrganizationMembers
{
    public function __construct(
        private AccountZone $zones,
    ) {}

    /**
     * @return list<array{zone: string, account: ZoneAccount, since: ?CarbonImmutable}>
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
                'zone' => $this->zones->of($account)->name,
                'account' => $account,
                'since' => $since instanceof \DateTimeInterface ? CarbonImmutable::instance($since) : null,
            ];
        }

        usort($members, static fn(array $a, array $b): int => [$a['account']->displayName(), $a['zone']] <=> [$b['account']->displayName(), $b['zone']]);

        return $members;
    }
}
