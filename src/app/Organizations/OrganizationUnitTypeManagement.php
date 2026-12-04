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

use Illuminate\Support\Str;
use Simplysmart\Polygon\Database\ColumnNames;
use Simplysmart\Polygon\Models\Organization;
use Simplysmart\Polygon\Models\OrganizationUnitType;

/**
 * Zmiany słownika typów jednostek (`organization_unit_types`): dodanie typu z kodem z nazwy (unikalnym, także wśród
 * usuniętych) na końcu listy, zmiana nazwy, prefiksu, ikony i znaczników oraz włączenie i wyłączenie — wyłączony typ
 * znika z wyboru, a jednostki go zachowują. Typ jednostki ustawia assign().
 */
final class OrganizationUnitTypeManagement
{
    private const int CODE_LENGTH = 24;

    public function create(OrganizationUnitTypeData $data): OrganizationUnitType
    {
        $type = new OrganizationUnitType();
        $type->forceFill([
            ...$this->attributes($data),
            OrganizationUnitType::CODE => $this->uniqueCode($data->name),
            ColumnNames::IS_ACTIVE => true,
            ColumnNames::SORT_ORDER => $this->lastSortOrder() + 10,
        ])->save();

        return $type;
    }

    public function update(OrganizationUnitType $type, OrganizationUnitTypeData $data): void
    {
        $type->forceFill($this->attributes($data))->save();
    }

    public function setActive(OrganizationUnitType $type, bool $active): void
    {
        $type->forceFill([ColumnNames::IS_ACTIVE => $active])->save();
    }

    /**
     * Typ jednostki (null — bez typu).
     */
    public function assign(Organization $unit, ?OrganizationUnitType $type): void
    {
        $unit->forceFill([Organization::UNIT_TYPE_ID => $type?->id])->save();
        $unit->setRelation('unitType', $type);
    }

    /**
     * @return array<string, mixed>
     */
    private function attributes(OrganizationUnitTypeData $data): array
    {
        return [
            ColumnNames::NAME => $data->name,
            'number_prefix' => mb_strtoupper($data->numberPrefix),
            'icon' => in_array($data->icon, Organization::ICONS, true) ? $data->icon : Organization::ICONS[0],
            'is_internal' => $data->isInternal,
            'is_public' => $data->isPublic,
        ];
    }

    private function lastSortOrder(): int
    {
        $last = OrganizationUnitType::query()->max(ColumnNames::SORT_ORDER);

        return is_numeric($last) ? (int) $last : 0;
    }

    private function uniqueCode(string $name): string
    {
        $base = Str::limit(Str::slug($name, '_'), self::CODE_LENGTH, '');
        $base = $base !== '' ? $base : 'type';
        $code = $base;

        for ($suffix = 2; OrganizationUnitType::withTrashed()->where(OrganizationUnitType::CODE, $code)->exists(); $suffix++) {
            $code = $base . '_' . $suffix;
        }

        return $code;
    }
}
