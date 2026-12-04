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

namespace Simplysmart\Polygon\Mail;

use Simplysmart\Polygon\Models\Organization;
use Simplysmart\Polygon\Organizations\OrganizationLogo;

/**
 * Logo maila wysyłanego w imieniu organizacji (ZoneMailable::forOrganization()): jej logo albo najbliższej nadrzędnej
 * (Organizations\OrganizationLogo::inherited()); null — mail bez logo (layout pokazuje nazwę aplikacji).
 */
final readonly class MailLogos
{
    public function __construct(
        private OrganizationLogo $logos,
    ) {}

    public function for(?int $organizationId): ?MailLogo
    {
        $organization = $organizationId === null ? null : Organization::query()->find($organizationId);
        $logo = $organization instanceof Organization ? $this->logos->inherited($organization) : null;

        return $logo === null ? null : new MailLogo($logo['organization']->name, $logo['file']);
    }
}
