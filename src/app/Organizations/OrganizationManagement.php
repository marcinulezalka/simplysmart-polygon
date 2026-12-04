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

use Simplysmart\Polygon\Database\ColumnNames;
use Simplysmart\Polygon\Database\RecordStatusTransitions;
use Simplysmart\Polygon\Enums\RecordStatus;
use Simplysmart\Polygon\Models\Organization;

/**
 * Zakładanie i zmiany organizacji (OrganizationData: nazwa, nazwa skrócona, dane firmy; firma → oddział przez
 * `parent_id`): drzewo bez cykli, organizacja nadrzędna musi być aktywna, a organizacji hero nie wolno wyłączyć ani
 * przenieść pod inną. Nowa organizacja bez e-maila do rozliczeń dostaje e-mail organizacji. Nic nie jest usuwane —
 * wyłączenie przechodzi w stan RecordStatus::Blocked, a włączenie wraca do Active (Database\RecordStatusTransitions);
 * wyłączona organizacja znika z wyboru kont (Queries\Organizations\ActiveMemberships).
 *
 * Departament (Organization::IS_DEPARTMENT) leży zawsze bezpośrednio pod jednostką i nie ma pod sobą organizacji; panel
 * go nie zakłada ani nie przenosi.
 */
final readonly class OrganizationManagement
{
    public function __construct(
        private RecordStatusTransitions $statuses,
    ) {}

    /**
     * @throws OrganizationChangeRejected
     */
    public function create(OrganizationData $data, ?Organization $parent = null): Organization
    {
        $this->ensureActiveParent($parent);
        $this->ensureUnitParent($parent);

        $columns = $data->columns();
        $columns[Organization::BILLING_EMAIL] ??= $columns[Organization::EMAIL];

        $organization = new Organization();
        $organization->forceFill([
            ColumnNames::NAME => $data->name,
            Organization::SHORT_NAME => $data->shortName,
            ...$columns,
            ColumnNames::PARENT_ID => $parent?->id,
            Organization::IS_DEPARTMENT => false,
            ColumnNames::IS_ACTIVE => true,
        ])->save();

        return $organization;
    }

    /**
     * @throws OrganizationChangeRejected
     */
    public function update(Organization $organization, OrganizationData $data, ?Organization $parent): void
    {
        if ($organization->isDepartment() && $parent?->id !== $organization->getAttribute(ColumnNames::PARENT_ID)) {
            throw OrganizationChangeRejected::because('a department stays under its unit.');
        }

        $this->ensurePlacement($organization, $parent);

        $organization->forceFill([
            ColumnNames::NAME => $data->name,
            Organization::SHORT_NAME => $data->shortName,
            ...$data->columns(),
            ColumnNames::PARENT_ID => $parent?->id,
        ])->save();
    }

    /**
     * @throws OrganizationChangeRejected
     */
    public function setActive(Organization $organization, bool $active): void
    {
        if (! $active && $organization->isHero()) {
            throw OrganizationChangeRejected::because('the hero organization cannot be disabled.');
        }

        $from = $active ? RecordStatus::Blocked : RecordStatus::Active;
        $to = $active ? RecordStatus::Active : RecordStatus::Blocked;

        if ($organization->getAttribute(ColumnNames::STATUS) === $from) {
            $organization->setRawAttributes($this->statuses->transition($organization, $to)->getAttributes(), true);
        }

        $organization->forceFill([ColumnNames::IS_ACTIVE => $active])->save();
    }

    /**
     * Miejsce organizacji w drzewie: hero bez nadrzędnej, nadrzędna aktywna, nie departament i nie z tej gałęzi.
     *
     * @throws OrganizationChangeRejected
     */
    private function ensurePlacement(Organization $organization, ?Organization $parent): void
    {
        if ($parent !== null && $organization->isHero()) {
            throw OrganizationChangeRejected::because('the hero organization cannot have a parent.');
        }

        $this->ensureActiveParent($parent);
        $this->ensureUnitParent($parent);
        $this->ensureNoCycle($organization, $parent);
    }

    private function ensureActiveParent(?Organization $parent): void
    {
        if ($parent !== null && $parent->getAttribute(ColumnNames::IS_ACTIVE) !== true) {
            throw OrganizationChangeRejected::because('the parent organization is disabled.');
        }
    }

    private function ensureUnitParent(?Organization $parent): void
    {
        if ($parent?->isDepartment() === true) {
            throw OrganizationChangeRejected::because('a department cannot have organizations under it.');
        }
    }

    private function ensureNoCycle(Organization $organization, ?Organization $parent): void
    {
        $visited = [];

        for ($current = $parent; $current !== null; $current = $this->parentOf($current)) {
            if ($current->id === $organization->id || in_array($current->id, $visited, true)) {
                throw OrganizationChangeRejected::because('the organization cannot be placed under itself or its branch.');
            }

            $visited[] = $current->id;
        }
    }

    private function parentOf(Organization $organization): ?Organization
    {
        $parentId = $organization->getAttribute(ColumnNames::PARENT_ID);

        return is_int($parentId) ? Organization::query()->find($parentId) : null;
    }
}
