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
 * Stan prośby o aktualizację słownika (Models\DictionaryUpdateRequest, kolumna `status`): czeka na administratora,
 * zatwierdzona (zadanie w kolejce), wykonana, nieudana albo odrzucona. Etykiety: `enums.dictionary_update_status.<value>`.
 */
enum DictionaryUpdateStatus: string implements HasLabel
{
    case Pending = 'pending';
    case Approved = 'approved';
    case Done = 'done';
    case Failed = 'failed';
    case Rejected = 'rejected';

    /**
     * Czy prośba jest jeszcze otwarta (czeka albo trwa) — wtedy kolejnej o ten sam słownik się nie tworzy.
     */
    public function isOpen(): bool
    {
        return $this === self::Pending || $this === self::Approved;
    }

    /**
     * Ton plakietki (modyfikator `.pg-badge--<ton>`; null — plakietka bazowa).
     */
    public function tone(): ?string
    {
        return match ($this) {
            self::Pending => 'warning',
            self::Approved => 'info',
            self::Done => 'success',
            self::Failed => 'danger',
            self::Rejected => null,
        };
    }

    public function label(): string
    {
        return PackageText::get('enums.dictionary_update_status.' . $this->value);
    }
}
