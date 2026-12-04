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

/**
 * Dane typu jednostki z formularza panelu (Organizations\OrganizationUnitTypeManagement): nazwa, prefiks numeru (wielkimi
 * literami), ikona z Models\Organization::ICONS oraz znaczniki struktury wewnętrznej i widoczności w publicznym grafiku.
 */
final readonly class OrganizationUnitTypeData
{
    public function __construct(
        public string $name,
        public string $numberPrefix = '',
        public string $icon = 'building',
        public bool $isInternal = false,
        public bool $isPublic = true,
    ) {}
}
