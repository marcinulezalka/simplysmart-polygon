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
use Illuminate\Http\Request;
use Illuminate\Routing\Redirector;
use Illuminate\Validation\Rule;
use Simplysmart\Polygon\Auth\AccountActor;
use Simplysmart\Polygon\Contracts\CurrentAccount;
use Simplysmart\Polygon\Contracts\CurrentZone;
use Simplysmart\Polygon\Http\StatusMessage;
use Simplysmart\Polygon\Localization\PackageText;
use Simplysmart\Polygon\Models\Organization;
use Simplysmart\Polygon\Organizations\OrganizationChangeRejected;
use Simplysmart\Polygon\Organizations\OrganizationMemberChanges;
use Simplysmart\Polygon\Panel\AdministratorGuard;
use Simplysmart\Polygon\Panel\ManagedAccounts;
use Simplysmart\Polygon\Panel\PanelScreen;
use Simplysmart\Polygon\Queries\Accounts\ZoneAccounts;
use Simplysmart\Polygon\Queries\Organizations\OrganizationList;
use Simplysmart\Polygon\Queries\Organizations\OrganizationMembers;
use Simplysmart\Polygon\Zones\ZoneDefinition;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * Członkowie organizacji na karcie organizacji (`organizations.manage`): dołączenie istniejącego konta wybranej strefy
 * po adresie e-mail i odłączenie członka razem z jego rolami w tej organizacji (Organizations\OrganizationMemberChanges).
 * Własnego konta i konta innego administratora bez kompletu jego uprawnień panel nie odłącza (Panel\AdministratorGuard).
 */
final readonly class OrganizationMemberController
{
    public function __construct(
        private PanelScreen $screen,
        private OrganizationList $organizations,
        private OrganizationMembers $members,
        private OrganizationMemberChanges $changes,
        private ManagedAccounts $managed,
        private ZoneAccounts $accounts,
        private AdministratorGuard $guard,
        private CurrentZone $zone,
        private CurrentAccount $account,
        private Redirector $redirect,
    ) {}

    public function store(Request $request, string $organization): RedirectResponse
    {
        $found = $this->organization($organization);
        $request->validate([
            'member_zone' => ['required', 'string', Rule::in(array_map(static fn(ZoneDefinition $zone): string => $zone->name, $this->managed->zones()))],
            'member_email' => ['required', 'string', 'email:rfc', 'max:255'],
        ], [], PackageText::attributes('panel.organizations.member', ['member_zone', 'member_email']));
        $zone = $this->managed->zone($request->string('member_zone')->toString());
        $account = $this->accounts->findByEmail($zone, $request->string('member_email')->toString());

        if ($account === null) {
            return $this->redirect->back()->withInput()->withErrors(['member_email' => PackageText::get('panel.organizations.member.not_found', ['zone' => $zone->name])]);
        }

        try {
            $this->changes->join($account, $found);
        } catch (OrganizationChangeRejected) {
            return $this->redirect->back()->withInput()->withErrors(['member_email' => PackageText::get('panel.organizations.member.rejected')]);
        }

        return $this->back($found, PackageText::get('panel.organizations.member.added', ['name' => $account->displayName()]));
    }

    public function destroy(string $organization, string $managedZone, string $account): RedirectResponse
    {
        $found = $this->organization($organization);
        $member = $this->members->find($found, $this->managed->zone($managedZone), $account) ?? throw new NotFoundHttpException();

        if ($this->guard->isOwnAccount($member['account'])) {
            return $this->redirect->back()->withErrors(['member' => PackageText::get('panel.organizations.member.own_account')]);
        }

        if (! $this->guard->mayChange($member['zone'], $member['account'])) {
            throw new AccessDeniedHttpException();
        }

        try {
            $this->changes->leave($member['account'], $found, AccountActor::of($this->zone->get(), $this->account->require()));
        } catch (OrganizationChangeRejected) {
            return $this->redirect->back()->withErrors(['member' => PackageText::get('panel.organizations.member.rejected')]);
        }

        return $this->back($found, PackageText::get('panel.organizations.member.removed', ['name' => $member['account']->displayName()]));
    }

    private function organization(string $token): Organization
    {
        return $this->organizations->find($token) ?? throw new NotFoundHttpException();
    }

    private function back(Organization $organization, string $message): RedirectResponse
    {
        $url = $this->redirect->getUrlGenerator()->route($this->screen->route(OrganizationController::SHOW), ['organization' => $organization->token]);

        return $this->redirect->to($url . '#org-members')->with(StatusMessage::KEY, $message);
    }
}
