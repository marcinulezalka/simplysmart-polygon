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
 * Wpis kanału bezpieczeństwa dziennika zdarzeń (EventLog\SecurityEvent::securityEntry()): strefa, konto, typ zdarzenia
 * (`event_log.types.<typ>`), wartości opisu i adres IP, gdy zdarzenie go zna.
 */
final readonly class SecurityEntry
{
    /**
     * @param array<string, scalar|null> $context
     */
    public function __construct(
        public string $zone,
        public int|string $accountId,
        public string $type,
        public array $context = [],
        public ?string $ip = null,
    ) {}

    /**
     * Wpis konta $accountId — null, gdy zdarzenie nie zna konta.
     *
     * @param array<string, scalar|null> $context
     */
    public static function of(string $zone, mixed $accountId, string $type, array $context = [], ?string $ip = null): ?self
    {
        return is_int($accountId) || is_string($accountId) ? new self($zone, $accountId, $type, $context, $ip) : null;
    }
}
