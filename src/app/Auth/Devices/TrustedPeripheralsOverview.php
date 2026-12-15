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
use Simplysmart\Polygon\Contracts\CurrentAccount;
use Simplysmart\Polygon\Contracts\CurrentZone;
use Simplysmart\Polygon\Contracts\TrustedPeripheralRepository;
use Simplysmart\Polygon\Enums\PeripheralKind;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;

/**
 * Urządzenia peryferyjne do widoku (strona bezpieczeństwa i jej odpowiedniki w strefach): urządzenia stacji konta,
 * zgłoszenia do zatwierdzenia (tylko dla konta z PeripheralApproval, inaczej null), stacja bieżącej przeglądarki
 * (CurrentStation; null — urządzenia nie da się tu zgłosić) i rodzaje do formularza. Strefa bez zaufanych urządzeń —
 * listy null, widok pomija sekcję.
 */
final readonly class TrustedPeripheralsOverview
{
    public function __construct(
        private CurrentZone $zone,
        private CurrentAccount $account,
        private TrustedPeripheralRepository $peripherals,
        private CurrentStation $station,
        private PeripheralApproval $approval,
    ) {}

    /**
     * @return array{peripherals: list<TrustedPeripheralRecord>|null, pendingPeripherals: list<TrustedPeripheralRecord>|null, currentStation: TrustedDeviceRecord|null, peripheralKinds: list<PeripheralKind>}
     */
    public function forRequest(Request $request): array
    {
        $accountId = $this->account->id() ?? throw new AccessDeniedHttpException();

        if (! $this->zone->get()->auth()->trustedDevicesEnabled) {
            return ['peripherals' => null, 'pendingPeripherals' => null, 'currentStation' => null, 'peripheralKinds' => PeripheralKind::cases()];
        }

        return [
            'peripherals' => $this->peripherals->forAccount($accountId),
            'pendingPeripherals' => $this->approval->allowed() ? $this->peripherals->pendingIn($this->approval->organizationId()) : null,
            'currentStation' => $this->station->forRequest($request),
            'peripheralKinds' => PeripheralKind::cases(),
        ];
    }
}
