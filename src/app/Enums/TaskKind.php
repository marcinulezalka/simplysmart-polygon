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
 * Rodzaj zadania konta (Models\AccountTask): zwykłe zgłoszenie, poprawka albo błąd — plakietka obok stanu
 * (panel/tasks/item.blade.php), gdy inny niż Plain.
 */
enum TaskKind: string implements HasLabel
{
    case Plain = 'plain';
    case Fix = 'fix';
    case Bug = 'bug';

    /**
     * Wariant plakietki rodzaju (`.pg-badge--<ton>`; pusty — plakietka neutralna, Plain się nie pokazuje).
     */
    public function tone(): string
    {
        return match ($this) {
            self::Plain => '',
            self::Fix => 'warning',
            self::Bug => 'danger',
        };
    }

    public function label(): string
    {
        return PackageText::get('enums.task_kind.' . $this->value);
    }
}
