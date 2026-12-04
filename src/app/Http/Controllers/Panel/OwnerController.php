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
use Simplysmart\Polygon\Auth\AccountActor;
use Simplysmart\Polygon\Contracts\CurrentAccount;
use Simplysmart\Polygon\Contracts\CurrentZone;
use Simplysmart\Polygon\Contracts\ZoneRegistry;
use Simplysmart\Polygon\Http\StatusMessage;
use Simplysmart\Polygon\Localization\PackageText;
use Simplysmart\Polygon\Panel\PanelScreen;
use Simplysmart\Polygon\Permissions\OwnerData;
use Simplysmart\Polygon\Permissions\OwnerProvisioningRejected;
use Simplysmart\Polygon\Permissions\ZoneOwnerProvisioners;
use Simplysmart\Polygon\Queries\Accounts\ZoneOwners;
use Simplysmart\Polygon\Queries\Organizations\OrganizationList;
use Simplysmart\Polygon\Zones\PolygonPermission;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * Sekcja „Właściciele stref” panelu: strefy, które zakładają właścicieli (Permissions\ZoneOwnerProvisioners), z ich
 * właścicielami (`owners.view`) i założenie właściciela (`owners.assign`) przez kontrakt strefy docelowej — panel nie
 * zna jej klas ani nie współdzieli z nią kont. Nadanie roli trafia do dziennika bezpieczeństwa konta z aktorem.
 */
final readonly class OwnerController
{
    public const string INDEX = 'owners.index';

    public function __construct(
        private PanelScreen $screen,
        private ZoneOwnerProvisioners $provisioners,
        private ZoneRegistry $zones,
        private ZoneOwners $owners,
        private OrganizationList $organizations,
        private CurrentZone $zone,
        private CurrentAccount $account,
        private ViewFactory $views,
        private Redirector $redirect,
    ) {}

    public function index(Request $request): View
    {
        $zones = [];

        foreach ($this->provisioners->zones() as $name) {
            if ($this->zones->has($name)) {
                $zone = $this->zones->get($name);
                $zones[] = ['zone' => $zone, 'owners' => $this->owners->of($zone)];
            }
        }

        return $this->views->make('polygon::panel.owners', [
            ...$this->screen->data($request),
            'zones' => $zones,
            'organizations' => $this->organizations->placeable(),
            'selectedZone' => $request->string('zone')->toString(),
            'selectedOrganization' => $request->string('organization')->toString(),
            'canAssign' => $this->screen->can(PolygonPermission::OwnersAssign),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $request->validate([
            'zone' => ['required', 'string', Rule::in($this->provisioners->zones())],
            'organization' => ['nullable', 'string', 'max:64'],
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email:rfc', 'max:255'],
        ], [], [
            'zone' => PackageText::get('panel.owners.zone'),
            'organization' => PackageText::get('panel.owners.organization'),
            'name' => PackageText::get('panel.owners.name'),
            'email' => PackageText::get('panel.owners.email'),
        ]);
        $zone = $request->string('zone')->toString();
        $token = $request->string('organization')->toString();
        $organization = $token === '' ? null : ($this->organizations->find($token) ?? throw new NotFoundHttpException());

        if ($organization !== null && ($organization->is_active !== true || $organization->isDepartment())) {
            return $this->redirect->back()->withInput()->withErrors(['organization' => PackageText::get('panel.owners.organization_inactive')]);
        }

        try {
            $account = $this->provisioners->for($zone)->provisionOwner(
                new OwnerData($request->string('name')->toString(), $request->string('email')->toString()),
                $organization,
                AccountActor::of($this->zone->get(), $this->account->require()),
            );
        } catch (OwnerProvisioningRejected $rejected) {
            return $this->redirect->back()->withInput()->withErrors(['organization' => PackageText::get('panel.owners.' . $rejected->reason)]);
        }

        return $this->redirect->route($this->screen->route(self::INDEX))
            ->with(StatusMessage::KEY, PackageText::get('panel.owners.created', ['name' => $account->displayName(), 'zone' => $zone]));
    }
}
