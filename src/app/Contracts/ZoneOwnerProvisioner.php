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

namespace Simplysmart\Polygon\Contracts;

use Simplysmart\Polygon\Auth\AccountActor;
use Simplysmart\Polygon\Models\Organization;
use Simplysmart\Polygon\Models\ZoneAccount;
use Simplysmart\Polygon\Permissions\OwnerData;

/**
 * Zakłada właściciela w strefie (konto w tabeli tej strefy z rolą `owner`). Panel strefy `polygon` woła ten kontrakt
 * przez rejestr Permissions\ZoneOwnerProvisioners, więc nie zna klas innych stref ani nie współdzieli z nimi kont.
 */
interface ZoneOwnerProvisioner
{
    /**
     * Nazwa strefy, w której powstaje właściciel.
     */
    public function zone(): string;

    /**
     * Konto właściciela (istniejące konto o tym adresie albo nowe, bez PIN-u) z rolą `owner` w organizacji; null — rola
     * globalna (strefa bez kontekstu organizacji).
     *
     * @throws \Simplysmart\Polygon\Permissions\OwnerProvisioningRejected Gdy strefa wymaga organizacji albo nie ma roli `owner`.
     */
    public function provisionOwner(OwnerData $owner, ?Organization $organization = null, ?AccountActor $actor = null): ZoneAccount;
}
