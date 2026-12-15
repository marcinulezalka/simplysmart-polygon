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
use Simplysmart\Polygon\Contracts\TrustedDeviceRepository;

/**
 * Stacja żądania: aktywne zaufane urządzenie zalogowanego konta, którego ciasteczko (DeviceCookie) ma zgodny selector
 * i validator (HMAC jak przy logowaniu, bez rotacji). Strefa bez zaufanych urządzeń, gość, brak ciasteczka, urządzenie
 * innego konta albo stary validator — null (przeglądarka nie jest stacją).
 */
final readonly class CurrentStation
{
    public function __construct(
        private CurrentZone $zone,
        private CurrentAccount $account,
        private TrustedDeviceRepository $devices,
        private DeviceTokenIssuer $tokens,
        private DeviceCookie $cookie,
    ) {}

    public function forRequest(Request $request): ?TrustedDeviceRecord
    {
        $zone = $this->zone->get();
        $accountId = $this->account->id();
        $token = $zone->auth()->trustedDevicesEnabled ? $this->cookie->read($zone, $request) : null;

        if ($token === null || $accountId === null) {
            return null;
        }

        $device = $this->devices->findActiveBySelector($token->selector);

        return $device !== null && $device->belongsTo($accountId) && $this->tokens->matches($token, $device->validatorHash) ? $device : null;
    }
}
