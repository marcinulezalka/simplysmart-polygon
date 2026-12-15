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

use Simplysmart\Polygon\Auth\Devices\TrustedPeripheralRecord;
use Simplysmart\Polygon\Enums\PeripheralKind;

/**
 * Urządzenia peryferyjne stacji bieżącej strefy (`<strefa>_trusted_peripherals`). Odczyty widzą tylko urządzenia
 * aktywnych stacji (nieodwołanych i niewygasłych zaufanych urządzeń).
 */
interface TrustedPeripheralRepository
{
    /**
     * Urządzenia wszystkich aktywnych stacji konta, od najnowszego.
     *
     * @return list<TrustedPeripheralRecord>
     */
    public function forAccount(int|string $accountId): array;

    /**
     * Niezatwierdzone urządzenia zgłoszone w organizacji (null — przez konta bez organizacji), od najstarszego.
     *
     * @return list<TrustedPeripheralRecord>
     */
    public function pendingIn(?int $organizationId): array;

    /**
     * Zatwierdzone urządzenia tego rodzaju na stacji, od najstarszego (np. kamery, które skaner może uruchomić).
     *
     * @return list<TrustedPeripheralRecord>
     */
    public function approvedOnStation(string $stationId, PeripheralKind $kind): array;

    public function findByToken(string $token): ?TrustedPeripheralRecord;

    /**
     * Urządzenie tego rodzaju już zgłoszone na stacji: kamera po identyfikatorze z przeglądarki, inne po nazwie.
     */
    public function findOnStation(string $stationId, PeripheralKind $kind, ?string $hardwareId, string $name): ?TrustedPeripheralRecord;

    public function create(
        string $stationId,
        int|string $accountId,
        ?int $organizationId,
        PeripheralKind $kind,
        string $name,
        ?string $hardwareId,
    ): TrustedPeripheralRecord;

    public function approve(string $id, int|string $approverId): void;

    public function delete(string $id): void;
}
