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

use Carbon\CarbonImmutable;
use Simplysmart\Polygon\Enums\PeripheralKind;

/**
 * Urządzenie peryferyjne aktywnej stacji odczytane z bazy, z nazwą stacji i konta, które je zgłosiło.
 */
final readonly class TrustedPeripheralRecord
{
    public function __construct(
        public string $id,
        public string $token,
        public string $stationId,
        public string $stationName,
        public int|string $accountId,
        public string $accountName,
        public ?int $organizationId,
        public PeripheralKind $kind,
        public string $name,
        public ?string $hardwareId,
        public CarbonImmutable $createdAt,
        public ?CarbonImmutable $approvedAt,
    ) {}

    public function isApproved(): bool
    {
        return $this->approvedAt !== null;
    }

    public function belongsTo(int|string $accountId): bool
    {
        return (string) $this->accountId === (string) $accountId;
    }
}
