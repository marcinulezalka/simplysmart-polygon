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

use Illuminate\Contracts\View\Factory as ViewFactory;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Redirector;
use Illuminate\Validation\Rule;
use Simplysmart\Polygon\Auth\AccountAlreadyExists;
use Simplysmart\Polygon\Auth\CreateZoneAccount;
use Simplysmart\Polygon\Contracts\CurrentAccount;
use Simplysmart\Polygon\Contracts\CurrentZone;
use Simplysmart\Polygon\Http\StatusMessage;
use Simplysmart\Polygon\Localization\PackageText;
use Simplysmart\Polygon\Panel\ManagedAccounts;
use Simplysmart\Polygon\Panel\PanelScreen;
use Simplysmart\Polygon\Permissions\OrganizationRoles;
use Simplysmart\Polygon\Permissions\RoleAssignment;
use Simplysmart\Polygon\Permissions\RoleAssignmentDenied;
use Simplysmart\Polygon\Queries\Accounts\ZoneAccounts;
use Simplysmart\Polygon\Zones\PolygonPermission;

/**
 * Sekcja „Administratorzy” panelu: konta strefy `polygon` z rolami (`accounts.view`), nadanie i odebranie roli
 * (`roles.manage`) i nowe konto administratora z rolą (`users.manage`). Zmiany ról przechodzą przez
 * Permissions\RoleAssignment (bez eskalacji, nie na własnym koncie), więc formularz pokazuje tylko role, które
 * zalogowany może nadać.
 */
final readonly class AdministratorController
{
    public const string INDEX = 'administrators.index';

    private const int PER_PAGE = 25;

    public function __construct(
        private PanelScreen $screen,
        private CurrentZone $zone,
        private CurrentAccount $account,
        private ZoneAccounts $accounts,
        private ManagedAccounts $managed,
        private OrganizationRoles $roles,
        private RoleAssignment $assignment,
        private ViewFactory $views,
        private Redirector $redirect,
    ) {}

    public function index(Request $request): View
    {
        $zone = $this->zone->get();
        $search = trim($request->string('q')->toString());
        $accounts = $this->accounts->page($zone, $search, self::PER_PAGE);
        $roles = [];

        foreach ($accounts->items() as $account) {
            $roles[$account->token] = $this->roles->names($account, null);
        }

        return $this->views->make('polygon::panel.administrators', [
            ...$this->screen->data($request),
            'zone' => $zone,
            'admin' => $this->account->require(),
            'accounts' => $accounts,
            'accountRoles' => $roles,
            'search' => $search,
            'assignable' => $this->screen->can(PolygonPermission::RolesManage) || $this->screen->can(PolygonPermission::UsersManage) ? $this->assignment->assignable($this->account->require()) : [],
            'canAssign' => $this->screen->can(PolygonPermission::RolesManage),
            'canCreate' => $this->screen->can(PolygonPermission::UsersManage),
        ]);
    }

    public function store(Request $request, CreateZoneAccount $create): RedirectResponse
    {
        $assignable = $this->assignment->assignable($this->account->require());
        $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email:rfc', 'max:255'],
            'role' => ['required', 'string', Rule::in($assignable)],
        ]);

        try {
            $account = $create->handle($this->zone->get(), $request->string('name')->toString(), $request->string('email')->toString());
        } catch (AccountAlreadyExists) {
            return $this->redirect->back()->withInput()->withErrors(['email' => PackageText::get('panel.administrators.exists')]);
        }

        $this->assignment->assign($this->account->require(), $account, $request->string('role')->toString());

        return $this->back()->with(StatusMessage::KEY, PackageText::get('panel.administrators.created', ['name' => $account->name]));
    }

    public function assign(Request $request, string $account): RedirectResponse
    {
        $request->validate(['role' => ['required', 'string', 'max:255']]);

        return $this->change($account, $request->string('role')->toString(), assign: true);
    }

    public function revoke(string $account, string $role): RedirectResponse
    {
        return $this->change($account, $role, assign: false);
    }

    private function change(string $token, string $role, bool $assign): RedirectResponse
    {
        $target = $this->managed->account($this->zone->get(), $token);
        $back = $this->back();

        try {
            $assign
                ? $this->assignment->assign($this->account->require(), $target, $role)
                : $this->assignment->revoke($this->account->require(), $target, $role);
        } catch (RoleAssignmentDenied) {
            return $back->withErrors(['role' => PackageText::get($target->is($this->account->require()) ? 'panel.administrators.own_account' : 'panel.administrators.role_denied')]);
        }

        return $back->with(StatusMessage::KEY, PackageText::get($assign ? 'panel.administrators.role_assigned' : 'panel.administrators.role_revoked', [
            'role' => $this->zone->get()->roleLabel($role),
            'name' => $target->name,
        ]));
    }

    private function back(): RedirectResponse
    {
        return $this->redirect->route($this->screen->route(self::INDEX));
    }
}
