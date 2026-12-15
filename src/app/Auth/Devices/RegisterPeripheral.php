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

use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Simplysmart\Polygon\Contracts\CurrentOrganization;
use Simplysmart\Polygon\Contracts\TrustedPeripheralRepository;
use Simplysmart\Polygon\Enums\PeripheralKind;

/**
 * Zgłoszenie urządzenia peryferyjnego bieżącej stacji (CurrentStation) w organizacji kontekstu konta; czeka na
 * zatwierdzenie (PeripheralApproval). Przeglądarka, która nie jest stacją, dostaje błąd pola rodzaju; urządzenie już
 * zgłoszone na stacji (kamera o tym samym identyfikatorze, inne o tej samej nazwie) nie powtarza się.
 */
final readonly class RegisterPeripheral
{
    public const string KIND_FIELD = 'kind';

    public const string NAME_FIELD = 'name';

    public const string HARDWARE_FIELD = 'hardware_id';

    public function __construct(
        private TrustedPeripheralRepository $peripherals,
        private CurrentStation $station,
        private CurrentOrganization $organization,
    ) {}

    /**
     * @return array{TrustedPeripheralRecord, bool} Urządzenie i czy zostało zgłoszone teraz (false — już było).
     */
    public function handle(Request $request, PeripheralKind $kind, string $name, ?string $hardwareId): array
    {
        $station = $this->station->forRequest($request)
            ?? throw ValidationException::withMessages([self::KIND_FIELD => text('account.peripherals.not_a_station')]);

        $existing = $this->peripherals->findOnStation($station->id, $kind, $hardwareId, $name);

        if ($existing !== null) {
            return [$existing, false];
        }

        return [$this->peripherals->create($station->id, $station->accountId, $this->organization->id(), $kind, $name, $hardwareId), true];
    }
}
