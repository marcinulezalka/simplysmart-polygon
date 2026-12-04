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
use Simplysmart\Polygon\Enums\EventChannel;
use Simplysmart\Polygon\Panel\ManagedAccounts;
use Simplysmart\Polygon\Panel\PanelScreen;
use Simplysmart\Polygon\Queries\EventLog\AuditEvents;
use Simplysmart\Polygon\Queries\EventLog\AuditFilters;

/**
 * Sekcja „Dziennik zdarzeń” panelu (`audit.view`): zdarzenia kont wszystkich stref od najnowszych (po 50) z filtrami
 * strefy, kanału, typu i zakresu dat — logowania, blokady, akcje administratorów, zmiany ról, powiadomienia.
 */
final readonly class AuditController
{
    public const string INDEX = 'audit.index';

    private const int PER_PAGE = 50;

    public function __construct(
        private PanelScreen $screen,
        private AuditEvents $events,
        private ManagedAccounts $managed,
        private ViewFactory $views,
    ) {}

    public function __invoke(Request $request): View
    {
        $filters = AuditFilters::fromRequest($request);

        return $this->views->make('polygon::panel.audit', [
            ...$this->screen->data($request),
            'filters' => $filters,
            'entries' => $this->events->page($filters, self::PER_PAGE),
            'zones' => $this->managed->zones(),
            'channels' => array_values(array_filter(EventChannel::cases(), static fn(EventChannel $channel): bool => $channel !== EventChannel::History)),
            'types' => $this->events->types(),
        ]);
    }
}
