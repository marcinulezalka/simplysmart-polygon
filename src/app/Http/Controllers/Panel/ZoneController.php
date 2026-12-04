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
use Illuminate\Http\Request;
use Simplysmart\Polygon\Panel\AccountAction;
use Simplysmart\Polygon\Panel\ManagedAccounts;
use Simplysmart\Polygon\Panel\PanelScreen;
use Simplysmart\Polygon\Queries\Accounts\ZoneAccounts;
use Simplysmart\Polygon\Zones\PolygonPermission;
use Simplysmart\Polygon\Zones\ZoneDefinition;

/**
 * Sekcja „Strefy i konta” panelu: strefy z logowaniem z liczbą kont (`zones.view`) i konta strefy (`accounts.view`) —
 * strona po 25 od najnowszych, wyszukiwanie po nazwie albo dokładnym adresie e-mail, akcje na koncie
 * (`accounts.manage`, Http\Controllers\Panel\AccountActionController).
 */
final readonly class ZoneController
{
    public const string INDEX = 'zones.index';

    public const string ACCOUNTS = 'zones.accounts';

    private const int PER_PAGE = 25;

    public function __construct(
        private PanelScreen $screen,
        private ManagedAccounts $managed,
        private ZoneAccounts $accounts,
        private ViewFactory $views,
    ) {}

    public function index(Request $request): View
    {
        $zones = array_map(fn(ZoneDefinition $zone): array => ['zone' => $zone, 'accounts' => $this->accounts->count($zone)], $this->managed->zones());

        return $this->views->make('polygon::panel.zones', [
            ...$this->screen->data($request),
            'zones' => $zones,
            'canListAccounts' => $this->screen->can(PolygonPermission::AccountsView),
        ]);
    }

    public function accounts(Request $request, string $managedZone): View
    {
        $zone = $this->managed->zone($managedZone);
        $search = trim($request->string('q')->toString());

        return $this->views->make('polygon::panel.zone-accounts', [
            ...$this->screen->data($request),
            'managedZone' => $zone,
            'search' => $search,
            'accounts' => $this->accounts->page($zone, $search, self::PER_PAGE),
            'actions' => $this->screen->can(PolygonPermission::AccountsManage) ? AccountAction::cases() : [],
        ]);
    }
}
