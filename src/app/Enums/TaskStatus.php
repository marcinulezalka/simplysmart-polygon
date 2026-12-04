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
 * Stan zadania konta (Models\AccountTask): otwarte, w toku, do sprawdzenia wdrożenia (zrobione i zacommitowane)
 * i wykonane.
 */
enum TaskStatus: string implements HasLabel
{
    case Open = 'open';
    case InProgress = 'in_progress';
    case Check = 'check';
    case Done = 'done';

    public function isDone(): bool
    {
        return $this === self::Done;
    }

    /**
     * Wariant plakietki stanu (`.pg-badge--<ton>`; pusty — plakietka neutralna).
     */
    public function tone(): string
    {
        return match ($this) {
            self::Open => 'info',
            self::InProgress => 'warning',
            self::Check => '',
            self::Done => 'success',
        };
    }

    public function label(): string
    {
        return PackageText::get('enums.task_status.' . $this->value);
    }
}
