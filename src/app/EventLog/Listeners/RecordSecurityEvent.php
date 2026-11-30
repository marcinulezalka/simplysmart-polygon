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

namespace Simplysmart\Polygon\EventLog\Listeners;

use Simplysmart\Polygon\Enums\EventChannel;
use Simplysmart\Polygon\EventLog\EventLog;
use Simplysmart\Polygon\EventLog\SecurityEvent;

/**
 * Zdarzenia logowania i konta (Auth\Events — kontrakt EventLog\SecurityEvent, nasłuchiwany w
 * Providers\EventLogServiceProvider) w dzienniku zdarzeń jako kanał bezpieczeństwa: wpis opisuje samo zdarzenie
 * (SecurityEvent::securityEntry() — typ zdarzenia, adres IP, gdy zdarzenie go zna, i wartości opisu
 * `event_log.types.<typ>`); zdarzenie bez konta nie trafia do dziennika.
 */
final readonly class RecordSecurityEvent
{
    public function __construct(
        private EventLog $log,
    ) {}

    public function handle(SecurityEvent $event): void
    {
        $entry = $event->securityEntry();

        if ($entry !== null) {
            $this->log->record($entry->zone, $entry->accountId, EventChannel::Security, $entry->type, context: $entry->context, ip: $entry->ip);
        }
    }
}
