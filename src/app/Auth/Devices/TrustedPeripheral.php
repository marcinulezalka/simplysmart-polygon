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

namespace Simplysmart\Polygon\Auth\Devices;

use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Simplysmart\Polygon\Enums\PeripheralKind;

/**
 * Wiersz tabeli `<strefa>_trusted_peripherals`; tabelę ustawia EloquentTrustedPeripheralRepository.
 */
final class TrustedPeripheral extends Model
{
    use HasUlids;

    public $timestamps = false;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'kind' => PeripheralKind::class,
            'organization_id' => 'integer',
            'created_at' => 'immutable_datetime',
            'approved_at' => 'immutable_datetime',
        ];
    }
}
