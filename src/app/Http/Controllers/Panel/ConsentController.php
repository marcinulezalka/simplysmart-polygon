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
use Simplysmart\Polygon\Consent\ConsentCategory;
use Simplysmart\Polygon\Consent\ConsentCookie;
use Simplysmart\Polygon\Enums\ConsentDecision;
use Simplysmart\Polygon\Panel\PanelScreen;
use Simplysmart\Polygon\Queries\Consent\ConsentStatistics;

/**
 * Sekcja „Zgody cookies” panelu (`settings.view`): podsumowanie decyzji i kategorii z ostatnich 30 dni oraz rejestr zgód
 * od najnowszych z wyszukiwaniem po identyfikatorze zgody (Queries\Consent\ConsentStatistics).
 */
final readonly class ConsentController
{
    public const string INDEX = 'consents.index';

    public const int DAYS = 30;

    private const int PER_PAGE = 50;

    public function __construct(
        private PanelScreen $screen,
        private ConsentStatistics $statistics,
        private ViewFactory $views,
    ) {}

    public function __invoke(Request $request): View
    {
        $search = trim($request->string('id')->toString());

        return $this->views->make('polygon::panel.consents', [
            ...$this->screen->data($request),
            'decisions' => $this->statistics->decisions(self::DAYS),
            'categories' => $this->statistics->categories(self::DAYS),
            'decisionCases' => ConsentDecision::cases(),
            'categoryCases' => ConsentCategory::cases(),
            'consents' => $this->statistics->page($search, self::PER_PAGE),
            'search' => $search,
            'days' => self::DAYS,
            'version' => ConsentCookie::VERSION,
        ]);
    }
}
