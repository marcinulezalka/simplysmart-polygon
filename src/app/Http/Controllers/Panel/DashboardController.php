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
use Simplysmart\Polygon\Navigation\VisibleNavigationItem;
use Simplysmart\Polygon\Panel\PanelNavigation;
use Simplysmart\Polygon\Panel\PanelScreen;
use Simplysmart\Polygon\Panel\Setup\SetupChecklist;

/**
 * Pulpit panelu zarządzania strefy `polygon`: lista konfiguracji systemu (Panel\Setup\SetupChecklist) i karta każdej
 * sekcji, którą konto może otworzyć (bez samego pulpitu).
 */
final readonly class DashboardController
{
    public function __construct(
        private PanelScreen $screen,
        private SetupChecklist $setup,
        private ViewFactory $views,
    ) {}

    public function __invoke(Request $request): View
    {
        $data = $this->screen->data($request);
        $cards = array_values(array_filter($data['sections'], static fn(VisibleNavigationItem $section): bool => ! str_ends_with($section->item->route, PanelNavigation::DASHBOARD)));

        return $this->views->make('polygon::panel.dashboard', [...$data, 'cards' => $cards, 'setup' => $this->setup->items()]);
    }
}
