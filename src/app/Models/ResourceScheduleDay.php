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

namespace Simplysmart\Polygon\Models;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Długość slotu bloku grafiku w jednym dniu (`resource_schedule_days`, docs/baza-danych.md §18): blok
 * (`schedule_id`), dzień (`day`) i długość slotu w minutach (`slot_minutes`) zamiast tej z grafiku — tylko w tym dniu
 * (ResourceSchedule::slotMinutesOn()). `name` to dzień „RRRR-MM-DD”. Zapisywany tylko przez Calendar\QueueRetiming.
 *
 * @property int $schedule_id
 * @property CarbonImmutable $day
 * @property int $slot_minutes
 * @property-read ResourceSchedule|null $schedule
 */
final class ResourceScheduleDay extends DataModel
{
    public const string TABLE = 'resource_schedule_days';

    public const string DAY = 'day';

    public const string SLOT_MINUTES = ResourceSchedule::SLOT_MINUTES;

    protected $table = self::TABLE;

    /**
     * @var array<string, mixed>
     */
    protected $attributes = ['is_active' => true];

    /**
     * @return BelongsTo<ResourceSchedule, $this>
     */
    public function schedule(): BelongsTo
    {
        return $this->belongsTo(ResourceSchedule::class, ResourceSchedule::FOREIGN_KEY);
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            ResourceSchedule::FOREIGN_KEY => 'integer',
            self::DAY => 'immutable_date',
            self::SLOT_MINUTES => 'integer',
        ];
    }
}
