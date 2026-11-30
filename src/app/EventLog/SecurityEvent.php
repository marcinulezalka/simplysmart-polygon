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

namespace Simplysmart\Polygon\EventLog;

/**
 * Zdarzenie zapisywane w dzienniku zdarzeń w kanale bezpieczeństwa (EventChannel::Security — listener
 * EventLog\Listeners\RecordSecurityEvent, nasłuchujący tego kontraktu): zdarzenie samo opisuje swój wpis (strefa, konto,
 * typ `event_log.types.<typ>`, wartości opisu i adres IP), więc nowe zdarzenie nie wymaga zmian w listenerze.
 */
interface SecurityEvent
{
    /**
     * Wpis dziennika zdarzenia; null — zdarzenie bez konta (np. wylogowanie sesji bez konta) nie trafia do dziennika.
     */
    public function securityEntry(): ?SecurityEntry;
}
