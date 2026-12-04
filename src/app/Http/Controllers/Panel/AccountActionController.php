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

namespace Simplysmart\Polygon\Http\Controllers\Panel;

use Illuminate\Http\RedirectResponse;
use Illuminate\Routing\Redirector;
use Simplysmart\Polygon\Auth\AccountActor;
use Simplysmart\Polygon\Auth\AccountAdministration;
use Simplysmart\Polygon\Contracts\CurrentAccount;
use Simplysmart\Polygon\Contracts\CurrentZone;
use Simplysmart\Polygon\Http\StatusMessage;
use Simplysmart\Polygon\Localization\PackageText;
use Simplysmart\Polygon\Panel\AccountAction;
use Simplysmart\Polygon\Panel\AdministratorGuard;
use Simplysmart\Polygon\Panel\ManagedAccounts;
use Simplysmart\Polygon\Panel\PanelScreen;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;

/**
 * Akcja panelu na koncie strefy (`accounts.manage`): usunięcie PIN-u, zdjęcie blokady albo wyłączenie konta. Własnego
 * konta nie zmienia (komunikat), konto innego administratora — tylko według Panel\AdministratorGuard (inaczej 403).
 */
final readonly class AccountActionController
{
    public function __construct(
        private PanelScreen $screen,
        private ManagedAccounts $managed,
        private AdministratorGuard $guard,
        private AccountAdministration $administration,
        private CurrentZone $zone,
        private CurrentAccount $account,
        private Redirector $redirect,
    ) {}

    public function __invoke(string $managedZone, string $account, AccountAction $action): RedirectResponse
    {
        $zone = $this->managed->zone($managedZone);
        $target = $this->managed->account($zone, $account);
        $back = $this->redirect->route($this->screen->route(ZoneController::ACCOUNTS), ['managedZone' => $zone->name]);

        if ($this->guard->isOwnAccount($target)) {
            return $back->withErrors(['account' => PackageText::get('panel.zones.own_account')]);
        }

        if (! $this->guard->mayChange($zone, $target)) {
            throw new AccessDeniedHttpException();
        }

        $actor = AccountActor::of($this->zone->get(), $this->account->require());

        match ($action) {
            AccountAction::ResetPin => $this->administration->resetPin($target, $actor),
            AccountAction::Unlock => $this->administration->unlock($target, $actor),
            AccountAction::Deactivate => $this->administration->deactivate($target, $actor),
        };

        return $back->with(StatusMessage::KEY, PackageText::get('panel.zones.action_done.' . $action->value, ['name' => $target->name]));
    }
}
