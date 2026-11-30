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

namespace Simplysmart\Polygon\Calendar;

use Carbon\CarbonImmutable;
use Closure;
use Illuminate\Database\ConnectionInterface;
use Illuminate\Database\Eloquent\Collection;
use Simplysmart\Polygon\Database\ColumnNames;
use Simplysmart\Polygon\Enums\BookingStatus;
use Simplysmart\Polygon\Localization\DateFormat;
use Simplysmart\Polygon\Models\Organization;
use Simplysmart\Polygon\Models\OrganizationResource;
use Simplysmart\Polygon\Models\ResourceBooking;
use Simplysmart\Polygon\Models\ResourceSchedule;
use Simplysmart\Polygon\Models\ResourceScheduleDay;
use Simplysmart\Polygon\Models\ZoneAccount;

/**
 * Przeliczenie kolejki wykonawcy w jednostce w jednym dniu (docs/baza-danych.md §18 → „Długość slotu w dniu”): każdy
 * blok grafiku ze slotami tego dnia (FreeSlots::blocksOn()) dostaje długość slotu $minutes tylko w tym dniu
 * (`resource_schedule_days`; wartość równa grafikowi usuwa zmianę), a rezerwacje kolejki bloku — nowe godziny według
 * swojego miejsca w kolejce (numeru slotu od początku bloku po dotychczasowej długości): miejsce n → początek bloku +
 * n × $minutes. Miejsca poza pełnymi slotami bloku stają się nadliczbowe (ResourceBooking::placeOverflow()), a
 * nadliczbowe, które się mieszczą — zwykłymi (placeInSlot()). Rezerwacje od ręki (isInstant()) i wskazane przez $keeps
 * (np. rozpoczęta wizyta) zostają na swojej godzinie i zajmują swoje miejsce. Blokady jak przy BookSlot (zasób,
 * wykonawca), w jednej transakcji.
 */
final readonly class QueueRetiming
{
    public function __construct(
        private ConnectionInterface $db,
        private FreeSlots $slots,
    ) {}

    /**
     * @param Closure(ResourceBooking): bool $keeps Czy rezerwacja zostaje na swojej godzinie.
     *
     * @return list<ResourceBooking> Rezerwacje z nową godziną rozpoczęcia (zmiana samego końca się nie liczy).
     *
     * @throws SlotUnavailable Gdy dzień minął albo wykonawca nie ma w nim w jednostce bloku ze slotami.
     * @throws ScheduleRejected Gdy $minutes jest krótsze niż ScheduleConflicts::MIN_SLOT_MINUTES albo dłuższe niż blok.
     */
    public function retime(Organization $unit, ZoneAccount $performer, CarbonImmutable $day, int $minutes, Closure $keeps): array
    {
        $day = $day->startOfDay();

        if ($day->lessThan(CarbonImmutable::today())) {
            throw new SlotUnavailable();
        }

        return $this->db->transaction(function () use ($unit, $performer, $day, $minutes, $keeps): array {
            $blocks = $this->slots->blocksOn($unit, $performer, $day);

            if ($blocks === []) {
                throw new SlotUnavailable();
            }

            foreach ($blocks as $block) {
                if ($minutes < ScheduleConflicts::MIN_SLOT_MINUTES || $block->minutes() < $minutes) {
                    throw new ScheduleRejected([ScheduleConflict::InvalidRange]);
                }
            }

            $resourceIds = array_values(array_unique(array_map(static fn(ResourceSchedule $block): int => $block->resource_id, $blocks)));
            OrganizationResource::query()->whereKey($resourceIds)->lockForUpdate()->get();
            $performer->newQuery()->whereKey($performer->id)->lockForUpdate()->first();
            $bookings = $this->bookings($unit, $performer, $resourceIds, $day);
            $moved = [];

            foreach ($blocks as $block) {
                $previous = max(1, (int) $block->slotMinutesOn($day));
                $this->saveDay($block, $day, $minutes);
                $held = array_values($bookings->filter(static fn(ResourceBooking $booking): bool => $booking->resource_id === $block->resource_id && ! $booking->isInstant() && $block->holds($booking))->all());
                $moved = [...$moved, ...$this->place($block, $day, $held, $previous, $minutes, $keeps)];
            }

            return $moved;
        });
    }

    /**
     * Nowe godziny rezerwacji kolejki bloku według ich miejsc (numer slotu po długości $previous); zajęte miejsce —
     * kolejne wolne.
     *
     * @param list<ResourceBooking> $held Rezerwacje kolejki bloku po godzinie.
     * @param Closure(ResourceBooking): bool $keeps
     *
     * @return list<ResourceBooking>
     */
    private function place(ResourceSchedule $block, CarbonImmutable $day, array $held, int $previous, int $minutes, Closure $keeps): array
    {
        $start = $day->setTimeFromTimeString($block->starts_at);
        $fullSlots = intdiv($block->minutes(), $minutes);
        $taken = [];
        $movable = [];

        foreach ($held as $booking) {
            $position = intdiv(max(0, $booking->starts_at->getTimestamp() - $start->getTimestamp()), 60 * $previous);

            if ($keeps($booking)) {
                $taken[$position] = true;
            } else {
                $movable[] = [$booking, $position];
            }
        }

        $moved = [];

        foreach ($movable as [$booking, $position]) {
            while (isset($taken[$position])) {
                $position++;
            }

            $taken[$position] = true;
            $startsAt = $start->addMinutes($position * $minutes);
            $position < $fullSlots ? $booking->placeInSlot($startsAt, $minutes) : $booking->placeOverflow($block, $startsAt);

            $isMoved = $booking->isDirty(ResourceBooking::STARTS_AT);

            if ($booking->isDirty()) {
                $booking->save();
            }

            if ($isMoved) {
                $moved[] = $booking;
            }
        }

        return $moved;
    }

    /**
     * Długość slotu bloku w dniu: wpis `resource_schedule_days`, a gdy równa grafikowi — bez wpisu.
     */
    private function saveDay(ResourceSchedule $block, CarbonImmutable $day, int $minutes): void
    {
        $query = ResourceScheduleDay::query();
        $query->where(ResourceSchedule::FOREIGN_KEY, $block->id);
        $query->whereDate(ResourceScheduleDay::DAY, $day->toDateString());
        $entry = $query->first();

        if ($minutes === $block->slot_minutes) {
            $entry?->delete();
        } else {
            $entry ??= new ResourceScheduleDay();
            $entry->forceFill([
                ColumnNames::NAME => $day->format(DateFormat::DATE),
                ResourceSchedule::FOREIGN_KEY => $block->id,
                ResourceScheduleDay::DAY => $day,
                ResourceScheduleDay::SLOT_MINUTES => $minutes,
            ])->save();
        }

        $block->forgetDays();
    }

    /**
     * Rezerwacje zajmujące termin wykonawcy w jednostce na zasobach $resourceIds w dniu, po godzinie (i id).
     *
     * @param list<int> $resourceIds
     *
     * @return Collection<int, ResourceBooking>
     */
    private function bookings(Organization $unit, ZoneAccount $performer, array $resourceIds, CarbonImmutable $day): Collection
    {
        $query = ResourceBooking::query();
        $query->where(Organization::FOREIGN_KEY, $unit->id);
        $query->whereIn(OrganizationResource::FOREIGN_KEY, $resourceIds);
        $query->where(ResourceSchedule::PERFORMER_TYPE, $performer->getMorphClass());
        $query->where(ResourceSchedule::PERFORMER_ID, $performer->id);
        $query->whereIn(ColumnNames::STATUS, BookingStatus::occupyingValues());
        $query->where(ResourceBooking::STARTS_AT, '>=', $day);
        $query->where(ResourceBooking::STARTS_AT, '<', $day->addDay());
        $query->orderBy(ResourceBooking::STARTS_AT)->orderBy(ColumnNames::ID);

        return $query->get();
    }
}
