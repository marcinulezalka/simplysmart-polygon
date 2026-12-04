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

namespace Simplysmart\Polygon\Panel;

use Simplysmart\Polygon\Contracts\HasLabel;
use Simplysmart\Polygon\Localization\PackageText;
use Simplysmart\Polygon\Models\ZoneAccount;

/**
 * Akcje panelu na koncie strefy (segment adresu): usunięcie PIN-u, zdjęcie blokady, wyłączenie konta
 * (Auth\AccountAdministration).
 */
enum AccountAction: string implements HasLabel
{
    case ResetPin = 'reset-pin';
    case Unlock = 'unlock';
    case Deactivate = 'deactivate';

    public function label(): string
    {
        return PackageText::get('panel.zones.action.' . $this->value);
    }

    /**
     * Czy akcja coś zmieni na koncie (przycisk tylko wtedy): PIN do usunięcia, blokada do zdjęcia, konto do wyłączenia.
     */
    public function appliesTo(ZoneAccount $account): bool
    {
        return match ($this) {
            self::ResetPin => $account->hasPin(),
            self::Unlock => $account->isLocked(),
            self::Deactivate => $account->is_active,
        };
    }
}
