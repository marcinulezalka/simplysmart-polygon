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

use Simplysmart\Polygon\Localization\DateFormat;
use Carbon\CarbonImmutable;
use Illuminate\Database\ConnectionInterface;
use Simplysmart\Polygon\Database\ColumnNames;
use Simplysmart\Polygon\Enums\BookingStatus;
use Simplysmart\Polygon\Models\Organization;
use Simplysmart\Polygon\Models\OrganizationResource;
use Simplysmart\Polygon\Models\ResourceBooking;
use Simplysmart\Polygon\Models\ResourceSchedule;
use Simplysmart\Polygon\Models\ZoneAccount;

/**
 * Rezerwacja slotu wykonawcy w jednostce (stan Booked, rodzaj $kind z paczki strefy): w transakcji blokuje
 * (`FOR UPDATE`) wiersz zasobu z grafiku, a po nim wiersz wykonawcy — w tej kolejności, bez zakleszczeń — i dopiero
 * wtedy sprawdza, że termin jest wolnym slotem (FreeSlots). Równoległa rezerwacja tego zasobu albo wykonawcy czeka na
 * blokadę, a potem widzi zajęty slot i kończy się SlotUnavailable. Wywołana w transakcji paczki strefy (np. razem
 * z danymi osoby) — staje się jej częścią.
 */
final readonly class BookSlot
{
    public function __construct(
        private ConnectionInterface $db,
        private FreeSlots $slots,
    ) {}

    /**
     * @throws SlotUnavailable Gdy termin nie jest (już) wolny.
     */
    public function book(Organization $unit, ZoneAccount $performer, CarbonImmutable $startsAt, string $kind, ?ZoneAccount $bookedBy = null): ResourceBooking
    {
        return $this->db->transaction(function () use ($unit, $performer, $startsAt, $kind, $bookedBy): ResourceBooking {
            $schedule = $this->slots->scheduleAt($unit, $performer, $startsAt) ?? throw new SlotUnavailable();
            OrganizationResource::query()->whereKey($schedule->resource_id)->lockForUpdate()->first();
            $performer->newQuery()->whereKey($performer->id)->lockForUpdate()->first();
            $slot = $this->slots->at($unit, $performer, $startsAt) ?? throw new SlotUnavailable();

            $booking = new ResourceBooking();
            $booking->forceFill([
                ColumnNames::NAME => $slot->startsAt->format(DateFormat::DATE_TIME),
                ColumnNames::STATUS => BookingStatus::Booked,
                Organization::FOREIGN_KEY => $unit->id,
                OrganizationResource::FOREIGN_KEY => $slot->resourceId,
                ResourceSchedule::PERFORMER_TYPE => $performer->getMorphClass(),
                ResourceSchedule::PERFORMER_ID => $performer->id,
                ResourceBooking::KIND => $kind,
                ResourceBooking::STARTS_AT => $slot->startsAt,
                ResourceBooking::ENDS_AT => $slot->endsAt,
                'booked_by_type' => $bookedBy?->getMorphClass(),
                'booked_by_id' => $bookedBy?->id,
            ])->save();

            return $booking;
        });
    }

    /**
     * Rezerwacja nadliczbowa: ponad wolne sloty, w kolejce po końcu bloku grafiku wykonawcy kończącego się o $endsAt
     * (FreeSlots::scheduleEndingAt()) — na jeden slot (`slot_minutes`) od pierwszego wolnego miejsca tej kolejki
     * (FreeSlots::nextOverflow(): koniec ostatniego pełnego slotu — ResourceSchedule::overflowStartsAt(), potem co slot), więc
     * każda ma własną godzinę. `json_attributes`
     * odróżnia ją (ResourceBooking::OVERFLOW) i wiąże z blokiem (ResourceBooking::OVERFLOW_AFTER); slotów nie zajmuje
     * (FreeSlots), więc nie blokuje następnego bloku. Blokady jak przy book() — miejsce w kolejce liczone dopiero pod nimi,
     * więc równoległe zapisy nie dostaną tej samej godziny. Czy wykonawca przyjmuje nadliczbowo — decyduje paczka strefy
     * przed wywołaniem; z $leftoverOnly tylko pierwsze miejsce kolejki w reszcie czasu bloku
     * (ResourceSchedule::startsInLeftover()), sprawdzane pod blokadami.
     *
     * @throws SlotUnavailable Gdy żaden blok grafiku nie kończy się o $endsAt, to blok dnia minionego (dzisiejszy —
     *                         także po końcu bloku, jak wolne sloty FreeSlots) albo z $leftoverOnly miejsce w reszcie
     *                         czasu bloku jest zajęte lub bloku bez reszty.
     */
    public function bookOverflow(Organization $unit, ZoneAccount $performer, CarbonImmutable $endsAt, string $kind, ?ZoneAccount $bookedBy = null, bool $leftoverOnly = false): ResourceBooking
    {
        return $this->db->transaction(function () use ($unit, $performer, $endsAt, $kind, $bookedBy, $leftoverOnly): ResourceBooking {
            $schedule = $this->slots->scheduleEndingAt($unit, $performer, $endsAt);

            if ($schedule === null || $endsAt->lessThan(CarbonImmutable::today())) {
                throw new SlotUnavailable();
            }

            OrganizationResource::query()->whereKey($schedule->resource_id)->lockForUpdate()->first();
            $performer->newQuery()->whereKey($performer->id)->lockForUpdate()->first();
            $startsAt = $this->slots->nextOverflow($schedule, $endsAt);

            if ($leftoverOnly && ! $schedule->startsInLeftover($startsAt)) {
                throw new SlotUnavailable();
            }

            $booking = new ResourceBooking();
            $booking->placeOverflow($schedule, $startsAt);
            $booking->forceFill([
                ColumnNames::STATUS => BookingStatus::Booked,
                Organization::FOREIGN_KEY => $unit->id,
                OrganizationResource::FOREIGN_KEY => $schedule->resource_id,
                ResourceSchedule::PERFORMER_TYPE => $performer->getMorphClass(),
                ResourceSchedule::PERFORMER_ID => $performer->id,
                ResourceBooking::KIND => $kind,
                'booked_by_type' => $bookedBy?->getMorphClass(),
                'booked_by_id' => $bookedBy?->id,
            ])->save();

            return $booking;
        });
    }

    /**
     * Rezerwacja od ręki: na godzinę $startsAt i $minutes minut na zasobie $resourceId, bez sprawdzania siatki slotów
     * grafiku (np. wizyta zapisana przez samego wykonawcę w chwili przyjęcia pacjenta). `json_attributes` odróżnia ją
     * (ResourceBooking::INSTANT). Blokady zasobu i wykonawcy jak przy book(), więc równoległe zapisy czekają na siebie;
     * czy wykonawca może tak zapisać i na którym zasobie — decyduje paczka strefy przed wywołaniem.
     */
    public function bookInstant(Organization $unit, ZoneAccount $performer, int $resourceId, CarbonImmutable $startsAt, int $minutes, string $kind, ?ZoneAccount $bookedBy = null): ResourceBooking
    {
        return $this->db->transaction(function () use ($unit, $performer, $resourceId, $startsAt, $minutes, $kind, $bookedBy): ResourceBooking {
            OrganizationResource::query()->whereKey($resourceId)->lockForUpdate()->first();
            $performer->newQuery()->whereKey($performer->id)->lockForUpdate()->first();

            $booking = new ResourceBooking();
            $booking->forceFill([
                ColumnNames::NAME => $startsAt->format(DateFormat::DATE_TIME),
                ColumnNames::STATUS => BookingStatus::Booked,
                Organization::FOREIGN_KEY => $unit->id,
                OrganizationResource::FOREIGN_KEY => $resourceId,
                ResourceSchedule::PERFORMER_TYPE => $performer->getMorphClass(),
                ResourceSchedule::PERFORMER_ID => $performer->id,
                ResourceBooking::KIND => $kind,
                ResourceBooking::STARTS_AT => $startsAt,
                ResourceBooking::ENDS_AT => $startsAt->addMinutes(max(1, $minutes)),
                ColumnNames::JSON_ATTRIBUTES => [ResourceBooking::INSTANT => true],
                'booked_by_type' => $bookedBy?->getMorphClass(),
                'booked_by_id' => $bookedBy?->id,
            ])->save();

            return $booking;
        });
    }
}
