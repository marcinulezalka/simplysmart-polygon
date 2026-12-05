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

namespace Simplysmart\Polygon\Profile;

use Simplysmart\Polygon\Database\ColumnNames;
use Simplysmart\Polygon\Models\ZoneAccount;

/**
 * Dane profilu konta strefy: imię i nazwisko (kolumna `name`) i język interfejsu (`json_default_settings.locale`, null —
 * domyślny). Awatar zapisuje Profile\AccountAvatar, wygląd — Profile\AccountAppearance.
 */
final readonly class AccountProfile
{
    public function update(ZoneAccount $account, string $name, ?string $locale): void
    {
        $account->forceFill([ColumnNames::NAME => $name]);
        $account->putDefaultSettings([AccountLocale::SETTING => $locale]);
    }
}
