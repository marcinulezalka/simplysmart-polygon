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

namespace Simplysmart\Polygon\Auth;

use Illuminate\Database\Eloquent\Model;
use Simplysmart\Polygon\Contracts\AccountStore;
use Simplysmart\Polygon\Contracts\CodeAndPinAccount;
use Simplysmart\Polygon\Zones\AccountZone;

/**
 * Akcje administratora na koncie strefy (bez UI; wywołuje je panel albo komenda). Każda unieważnia sesje i zaufane
 * urządzenia konta, a dziennik bezpieczeństwa konta zapisuje powód (Events\AccountAccessRevoked z aktorem). Konto
 * może należeć do innej strefy niż żądanie: akcja działa w strefie konta (Zones\AccountZone).
 */
final readonly class AccountAdministration
{
    public function __construct(
        private AccountStore $store,
        private RevokeAccountAccess $revoke,
        private AccountZone $zones,
    ) {}

    /**
     * Usuwa PIN; właściciel ustawi nowy po kodzie z e-maila przy najbliższym logowaniu.
     */
    public function resetPin(Model&CodeAndPinAccount $account, ?AccountActor $actor = null): void
    {
        $this->store->clearPin($account);
        $this->revoke->handle($this->zones->of($account), $account, AccessRevocationReason::PinReset, $actor);
    }

    /**
     * Zdejmuje blokadę po błędnych PIN-ach.
     */
    public function unlock(Model&CodeAndPinAccount $account, ?AccountActor $actor = null): void
    {
        $this->store->unlock($account);
        $this->revoke->handle($this->zones->of($account), $account, AccessRevocationReason::Unlocked, $actor);
    }

    /**
     * Wyłącza konto: logowanie przechodzi ścieżką bez ujawniania konta, otwarte sesje są wylogowywane.
     */
    public function deactivate(Model&CodeAndPinAccount $account, ?AccountActor $actor = null): void
    {
        $this->store->deactivate($account);
        $this->revoke->handle($this->zones->of($account), $account, AccessRevocationReason::Deactivated, $actor);
    }
}
