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

namespace Simplysmart\Polygon\Enums;

use Simplysmart\Polygon\Contracts\HasLabel;
use Simplysmart\Polygon\Localization\PackageText;

/**
 * Stan przebiegu synchronizacji słownika (`dictionary_syncs.status`).
 */
enum DictionarySyncStatus: string implements HasLabel
{
    case Running = 'running';
    case Completed = 'completed';
    case Failed = 'failed';

    public function tone(): string
    {
        return match ($this) {
            self::Running => 'info',
            self::Completed => 'success',
            self::Failed => 'danger',
        };
    }

    public function label(): string
    {
        return PackageText::get('enums.dictionary_sync_status.' . $this->value);
    }
}
