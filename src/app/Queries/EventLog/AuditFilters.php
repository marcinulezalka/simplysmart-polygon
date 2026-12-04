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

namespace Simplysmart\Polygon\Queries\EventLog;

use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Simplysmart\Polygon\Enums\EventChannel;
use Throwable;

/**
 * Filtry dziennika zdarzeń w panelu z adresu: strefa, kanał (bez historii), typ zdarzenia i zakres dat `RRRR-MM-DD`;
 * pusta albo błędna wartość to brak filtra.
 */
final readonly class AuditFilters
{
    public function __construct(
        public ?string $zone = null,
        public ?EventChannel $channel = null,
        public ?string $type = null,
        public ?CarbonImmutable $from = null,
        public ?CarbonImmutable $to = null,
    ) {}

    public static function fromRequest(Request $request): self
    {
        $channel = EventChannel::tryFrom(self::text($request, 'channel') ?? '');

        return new self(
            self::text($request, 'zone'),
            $channel === EventChannel::History ? null : $channel,
            self::text($request, 'type'),
            self::date(self::text($request, 'from')),
            self::date(self::text($request, 'to')),
        );
    }

    private static function text(Request $request, string $key): ?string
    {
        $value = trim($request->string($key)->toString());

        return $value === '' ? null : mb_substr($value, 0, 64);
    }

    private static function date(?string $value): ?CarbonImmutable
    {
        if ($value === null || preg_match('/^\d{4}-\d{2}-\d{2}$/D', $value) !== 1) {
            return null;
        }

        try {
            return CarbonImmutable::createFromFormat('Y-m-d', $value) ?: null;
        } catch (Throwable) {
            return null;
        }
    }
}
