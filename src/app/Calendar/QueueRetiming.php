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
                self::assertFits($block, $minutes);
            }

            $resourceIds = array_values(array_unique(array_map(static fn(ResourceSchedule $block): int => $block->resource_id, $blocks)));
            OrganizationResource::query()->whereKey($resourceIds)->lockForUpdate()->get();
            $performer->newQuery()->whereKey($performer->id)->lockForUpdate()->first();
            $bookings = $this->bookings($unit->id, $performer->getMorphClass(), $performer->id, $resourceIds, $day, $day->addDay());
            $moved = [];

            foreach ($blocks as $block) {
                $moved = [...$moved, ...$this->retimeOn($block, $day, $minutes, $keeps, $bookings)];
            }

            return $moved;
        });
    }

    /**
     * Przeliczenie kolejki jednego bloku grafiku w dniu $day (inne bloki wykonawcy tego dnia bez zmian) — reguły jak
     * retime().
     *
     * @param Closure(ResourceBooking): bool $keeps
     *
     * @return list<ResourceBooking>
     *
     * @throws SlotUnavailable Gdy dzień minął, blok w nim nie obowiązuje, nie ma slotów albo wykonawcy.
     * @throws ScheduleRejected Gdy $minutes jest krótsze niż ScheduleConflicts::MIN_SLOT_MINUTES albo dłuższe niż blok.
     */
    public function retimeBlock(ResourceSchedule $block, CarbonImmutable $day, int $minutes, Closure $keeps): array
    {
        $day = $day->startOfDay();

        if ($day->lessThan(CarbonImmutable::today()) || ! $block->appliesOn($day) || $block->fills_gaps || (int) $block->slot_minutes < 1 || $block->performer_type === null || $block->performer_id === null) {
            throw new SlotUnavailable();
        }

        self::assertFits($block, $minutes);

        return $this->db->transaction(function () use ($block, $day, $minutes, $keeps): array {
            $this->lock($block);
            $bookings = $this->bookings($block->organization_id, (string) $block->performer_type, (int) $block->performer_id, [$block->resource_id], $day, $day->addDay());

            return $this->retimeOn($block, $day, $minutes, $keeps, $bookings);
        });
    }

    /**
     * Przeliczenie kolejek bloku grafiku na nową stałą długość slotu $minutes od dnia $from (null — od dziś) we
     * wszystkich kolejnych dniach z rezerwacjami — przed zapisem nowej długości w grafiku (Calendar\SaveSchedule), bo
     * miejsca w kolejce liczą się z dotychczasowej. Dzień $from przeliczany zawsze, kolejne dni z własną długością
     * (slotMinutesOn() inna niż grafik) zostają bez zmian. Dni bloku od dziś do dnia przed $from zachowują dotychczasową
     * długość (wpis `resource_schedule_days`). Każdy przeliczony dzień dostaje wpis z $minutes — po zapisie grafiku
     * zbędny (forgetMatchingDays()).
     *
     * @param Closure(ResourceBooking): bool $keeps
     *
     * @return list<ResourceBooking>
     *
     * @throws ScheduleRejected Gdy $minutes jest krótsze niż ScheduleConflicts::MIN_SLOT_MINUTES albo dłuższe niż blok.
     */
    public function retimeFuture(ResourceSchedule $block, int $minutes, Closure $keeps, ?CarbonImmutable $from = null): array
    {
        if ($block->fills_gaps || (int) $block->slot_minutes < 1 || $block->performer_type === null || $block->performer_id === null) {
            return [];
        }

        self::assertFits($block, $minutes);
        $today = CarbonImmutable::today();
        $from = $from === null ? $today : $from->startOfDay()->max($today);

        return $this->db->transaction(function () use ($block, $minutes, $keeps, $today, $from): array {
            $this->lock($block);
            $previous = (int) $block->slot_minutes;

            for ($day = $today; $day->lessThan($from); $day = $day->addDay()) {
                if ($block->appliesOn($day) && ! $block->changedOn($day) && $previous !== $minutes) {
                    $this->pinDay($block, $day, $previous);
                }
            }

            $bookings = $this->bookings($block->organization_id, (string) $block->performer_type, (int) $block->performer_id, [$block->resource_id], $from, null);
            $days = $block->appliesOn($from) ? [$from->toDateString() => $from] : [];

            foreach ($bookings as $booking) {
                $day = $booking->starts_at->startOfDay();

                if ($block->appliesOn($day) && $block->holds($booking) && ! $block->changedOn($day)) {
                    $days[$day->toDateString()] ??= $day;
                }
            }

            $moved = [];

            foreach ($days as $day) {
                $moved = [...$moved, ...$this->retimeOn($block, $day, $minutes, $keeps, $bookings)];
            }

            return $moved;
        });
    }

    /**
     * Wpis `resource_schedule_days` z długością $minutes w dniu $day — także równą grafikowi (dzień zachowuje ją po zmianie
     * grafiku, retimeFuture()).
     */
    private function pinDay(ResourceSchedule $block, CarbonImmutable $day, int $minutes): void
    {
        $this->writeDay($block, $day, $minutes);
    }

    /**
     * Usuwa na stałe wpisy `resource_schedule_days` bloku z długością równą tej z grafiku (po zmianie grafiku —
     * retimeFuture()); wpisy dni to pochodna grafiku, więc bez miękkiego usuwania (historia zostaje w tabeli historii).
     */
    public function forgetMatchingDays(ResourceSchedule $block): void
    {
        ResourceScheduleDay::query()
            ->where(ResourceSchedule::FOREIGN_KEY, $block->id)
            ->where(ResourceScheduleDay::SLOT_MINUTES, (int) $block->slot_minutes)
            ->get()
            ->each(static fn(ResourceScheduleDay $day): ?bool => $day->forceDelete());
        $block->forgetDays();
    }

    /**
     * Długość dnia i nowe godziny kolejki bloku w dniu $day spośród rezerwacji $bookings.
     *
     * @param Closure(ResourceBooking): bool $keeps
     * @param Collection<int, ResourceBooking> $bookings
     *
     * @return list<ResourceBooking>
     */
    private function retimeOn(ResourceSchedule $block, CarbonImmutable $day, int $minutes, Closure $keeps, Collection $bookings): array
    {
        $previous = max(1, (int) $block->slotMinutesOn($day));
        $this->saveDay($block, $day, $minutes);
        $held = array_values($bookings->filter(static fn(ResourceBooking $booking): bool => $booking->resource_id === $block->resource_id
            && $booking->starts_at->isSameDay($day)
            && ! $booking->isInstant()
            && $block->holds($booking))->all());

        return $this->place($block, $day, $held, $previous, $minutes, $keeps);
    }

    /**
     * @throws ScheduleRejected Gdy $minutes jest krótsze niż ScheduleConflicts::MIN_SLOT_MINUTES albo dłuższe niż blok.
     */
    private static function assertFits(ResourceSchedule $block, int $minutes): void
    {
        if ($minutes < ScheduleConflicts::MIN_SLOT_MINUTES || $block->minutes() < $minutes) {
            throw new ScheduleRejected([ScheduleConflict::InvalidRange]);
        }
    }

    /**
     * Blokady jak przy BookSlot: wiersz zasobu bloku, potem wykonawcy.
     */
    private function lock(ResourceSchedule $block): void
    {
        OrganizationResource::query()->whereKey($block->resource_id)->lockForUpdate()->first();
        $block->performerAccount()?->newQuery()->whereKey($block->performer_id)->lockForUpdate()->first();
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
        if ($minutes === $block->slot_minutes) {
            $this->dayEntry($block, $day)?->forceDelete();
            $block->forgetDays();

            return;
        }

        $this->writeDay($block, $day, $minutes);
    }

    /**
     * Wpis `resource_schedule_days` bloku w dniu — także usunięty miękko (DataModel ma SoftDeletes, a unikalny klucz
     * bloku i dnia obejmuje i takie wiersze), albo null.
     */
    private function dayEntry(ResourceSchedule $block, CarbonImmutable $day): ?ResourceScheduleDay
    {
        $query = ResourceScheduleDay::withTrashed();
        $query->where(ResourceSchedule::FOREIGN_KEY, $block->id);
        $query->whereDate(ResourceScheduleDay::DAY, $day->toDateString());

        return $query->first();
    }

    /**
     * Zapisuje długość $minutes bloku w dniu $day: istniejący wpis (usunięty miękko — przywrócony) albo nowy.
     */
    private function writeDay(ResourceSchedule $block, CarbonImmutable $day, int $minutes): void
    {
        $entry = $this->dayEntry($block, $day) ?? new ResourceScheduleDay();

        if ($entry->trashed()) {
            $entry->restore();
        }

        $entry->forceFill([
            ColumnNames::NAME => $day->format(DateFormat::DATE),
            ResourceSchedule::FOREIGN_KEY => $block->id,
            ResourceScheduleDay::DAY => $day,
            ResourceScheduleDay::SLOT_MINUTES => $minutes,
        ])->save();
        $block->forgetDays();
    }

    /**
     * Rezerwacje zajmujące termin wykonawcy w jednostce na zasobach $resourceIds od $from (do $until; null — bez końca),
     * po godzinie (i id).
     *
     * @param list<int> $resourceIds
     *
     * @return Collection<int, ResourceBooking>
     */
    private function bookings(int $unitId, string $performerType, int $performerId, array $resourceIds, CarbonImmutable $from, ?CarbonImmutable $until): Collection
    {
        $query = ResourceBooking::query();
        $query->where(Organization::FOREIGN_KEY, $unitId);
        $query->whereIn(OrganizationResource::FOREIGN_KEY, $resourceIds);
        $query->where(ResourceSchedule::PERFORMER_TYPE, $performerType);
        $query->where(ResourceSchedule::PERFORMER_ID, $performerId);
        $query->whereIn(ColumnNames::STATUS, BookingStatus::occupyingValues());
        $query->where(ResourceBooking::STARTS_AT, '>=', $from);

        if ($until !== null) {
            $query->where(ResourceBooking::STARTS_AT, '<', $until);
        }

        $query->orderBy(ResourceBooking::STARTS_AT)->orderBy(ColumnNames::ID);

        return $query->get();
    }
}
