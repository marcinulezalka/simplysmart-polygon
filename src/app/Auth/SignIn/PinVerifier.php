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

namespace Simplysmart\Polygon\Auth\SignIn;

use Illuminate\Contracts\Events\Dispatcher;
use Illuminate\Contracts\Hashing\Hasher;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;
use Simplysmart\Polygon\Auth\Events\AccountLocked;
use Simplysmart\Polygon\Auth\Events\SignInRejected;
use Simplysmart\Polygon\Contracts\AccountStore;
use Simplysmart\Polygon\Contracts\CodeAndPinAccount;
use Simplysmart\Polygon\Contracts\CurrentZone;

/**
 * Sprawdza PIN konta: przy poprawnym aktualizuje przestarzały hash, przy błędnym liczy próby
 * i blokuje konto na coraz dłużej (licznik i poziom blokady zeruje dopiero udane logowanie).
 * Całe sprawdzenie idzie w transakcji na zablokowanym wierszu konta (AccountStore::lockForUpdate()) — równoległe
 * żądania czekają na siebie, więc nie zgadną więcej niż `pin.max_attempts` razy przed blokadą. Zdarzenia (maile)
 * wychodzą po zatwierdzeniu transakcji.
 */
final readonly class PinVerifier
{
    public function __construct(
        private Hasher $hasher,
        private AccountStore $store,
        private Dispatcher $events,
        private CurrentZone $zone,
    ) {}

    public function verify(Model&CodeAndPinAccount $account, string $pin, ?string $ip): PinCheckResult
    {
        [$result, $events] = $account->getConnection()->transaction(fn(): array => $this->check($account, $pin, $ip));

        foreach ($events as $event) {
            $this->events->dispatch($event);
        }

        return $result;
    }

    /**
     * @return array{0: PinCheckResult, 1: list<SignInRejected|AccountLocked>}
     */
    private function check(Model&CodeAndPinAccount $account, string $pin, ?string $ip): array
    {
        $this->store->lockForUpdate($account);

        if ($account->isLocked()) {
            return [PinCheckResult::Locked, []];
        }

        $hash = $account->pinHash();

        if ($hash !== null && $this->hasher->check($pin, $hash)) {
            if ($this->hasher->needsRehash($hash)) {
                $this->store->setPinHash($account, $this->hasher->make($pin));
            }

            return [PinCheckResult::Valid, []];
        }

        $zone = $this->zone->get();
        $failed = $this->store->recordFailedPin($account);
        $events = [new SignInRejected($zone->name, $account, $failed, $ip)];

        if ($failed < $zone->auth()->pinMaxAttempts) {
            return [PinCheckResult::Invalid, $events];
        }

        $until = Carbon::now()->addMinutes($zone->auth()->lockoutMinutesFor($account->lockLevel()));
        $this->store->lock($account, $until);
        $events[] = new AccountLocked($zone->name, $account, $until);

        return [PinCheckResult::Locked, $events];
    }
}
