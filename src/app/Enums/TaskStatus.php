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
 * i wykonane, albo jeden ze stanów zamkniętych bez zwykłego wykonania (przerwane, zatrzymane, usunięte, zakończone
 * bez wykonania) — isClosed() mówi, które z nich znikają z listy niewykonanych (Queries\Tasks\AccountTaskList).
 */
enum TaskStatus: string implements HasLabel
{
    case Open = 'open';
    case InProgress = 'in_progress';
    case Check = 'check';
    case Done = 'done';
    case Stopped = 'stopped';
    case Terminated = 'terminated';
    case Deleted = 'deleted';
    case WontFix = 'wont_fix';

    public function isDone(): bool
    {
        return $this === self::Done;
    }

    /**
     * Stan zamknięty — wykonane albo zamknięte bez zwykłego wykonania; znika z listy niewykonanych.
     */
    public function isClosed(): bool
    {
        return match ($this) {
            self::Done, self::Terminated, self::Deleted, self::WontFix => true,
            self::Open, self::InProgress, self::Check, self::Stopped => false,
        };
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
            self::Stopped => '',
            self::Terminated, self::Deleted => 'danger',
            self::WontFix => '',
        };
    }

    public function label(): string
    {
        return PackageText::get('enums.task_status.' . $this->value);
    }
}
