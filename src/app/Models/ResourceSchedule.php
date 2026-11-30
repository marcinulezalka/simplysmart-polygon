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

use Simplysmart\Polygon\Localization\DateFormat;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Simplysmart\Polygon\Calendar\Performer;
use Simplysmart\Polygon\Calendar\ValidityPeriod;
use Simplysmart\Polygon\Calendar\WeekCycle;
use Simplysmart\Polygon\Enums\BookingStatus;
use Simplysmart\Polygon\Models\Relations\BelongsToOrganization;

/**
 * Grafik zasobu (`resource_schedules`, docs/baza-danych.md §18): dostępność zasobu (`resource_id`) dla jednostki
 * (`organization_id`) w dniu tygodnia ISO (`weekday`, 1 = poniedziałek), w przedziale `starts_at`–`ends_at`
 * (`HH:MM:SS`), opcjonalnie z wykonawcą (`performer` — konto strefy, np. lekarz) i podziałem na sloty po
 * `slot_minutes` minut, co `week_interval` tygodni od tygodnia `valid_from` (1 — co tydzień, Calendar\WeekCycle), ważna od
 * `valid_from` do `valid_to` (bez końca: null). Z `fills_gaps` grafik nie zajmuje zasobu na wyłączność — wypełnia jego wolny
 * czas (najem na żądanie): terminy tylko poza innym grafikiem zasobu, oknami najmu na wyłączność i rezerwacjami. `name` to przedział „HH:MM–HH:MM”.
 * Zapisywany tylko przez Calendar\SaveSchedule (bez kolizji zasobu, wykonawcy i najmu), instalator i wypowiedzenie
 * najmu (Leases\SaveLease::terminate() skraca okres grafiku najemcy).
 *
 * @property int $organization_id
 * @property int $resource_id
 * @property string|null $performer_type
 * @property int|null $performer_id
 * @property int $weekday
 * @property string $starts_at
 * @property string $ends_at
 * @property int|null $slot_minutes
 * @property int $week_interval
 * @property bool $fills_gaps
 * @property CarbonImmutable $valid_from
 * @property CarbonImmutable|null $valid_to
 * @property-read Organization|null $organization
 * @property-read OrganizationResource|null $resource
 * @property-read ZoneAccount|null $performer
 */
final class ResourceSchedule extends DataModel
{
    use BelongsToOrganization;

    public const string TABLE = 'resource_schedules';

    public const string FOREIGN_KEY = 'schedule_id';

    /** Nazwa relacji morph wykonawcy (kolumny `performer_type`, `performer_id`). */
    public const string PERFORMER = 'performer';

    public const string PERFORMER_TYPE = 'performer_type';

    public const string PERFORMER_ID = 'performer_id';

    public const string WEEKDAY = 'weekday';

    public const string STARTS_AT = 'starts_at';

    public const string ENDS_AT = 'ends_at';

    public const string SLOT_MINUTES = 'slot_minutes';

    public const string WEEK_INTERVAL = 'week_interval';

    /** Grafik wypełniający wolny czas zasobu (najem na żądanie): bez wyłączności zasobu. */
    public const string FILLS_GAPS = 'fills_gaps';

    public const string VALID_FROM = ValidityPeriod::FROM;

    public const string VALID_TO = ValidityPeriod::TO;

    protected $table = self::TABLE;

    /**
     * @var array<string, mixed>
     */
    protected $attributes = ['is_active' => true, self::WEEK_INTERVAL => 1, self::FILLS_GAPS => false];

    /**
     * Długości slotu w dniach wczytane z `resource_schedule_days` (slotMinutesOn(), preloadDays()): dzień „RRRR-MM-DD”
     * => minuty albo null (dzień bez zmiany).
     *
     * @var array<string, int|null>
     */
    private array $dayMinutes = [];

    /**
     * @return BelongsTo<OrganizationResource, $this>
     */
    public function resource(): BelongsTo
    {
        return $this->belongsTo(OrganizationResource::class, OrganizationResource::FOREIGN_KEY);
    }

    /**
     * @return MorphTo<\Illuminate\Database\Eloquent\Model, $this>
     */
    public function performer(): MorphTo
    {
        return $this->morphTo(self::PERFORMER);
    }

    /**
     * Konto strefy przyjmującego albo null (Calendar\Performer::account()).
     */
    public function performerAccount(): ?ZoneAccount
    {
        return Performer::account($this->performer);
    }

    /**
     * Nazwa przyjmującego do wyświetlenia; bez wykonawcy — pusty tekst (Calendar\Performer::name()).
     */
    public function performerName(): string
    {
        return Performer::name($this->performer);
    }

    /**
     * Początek przedziału „HH:MM”.
     */
    public function from(): string
    {
        return substr($this->starts_at, 0, 5);
    }

    /**
     * Koniec przedziału „HH:MM”.
     */
    public function to(): string
    {
        return substr($this->ends_at, 0, 5);
    }

    /**
     * Cykl tygodni grafiku (od tygodnia `valid_from`).
     */
    public function cycle(): WeekCycle
    {
        return new WeekCycle($this->week_interval, $this->valid_from);
    }

    /**
     * Czy grafik obowiązuje w dniu $day (dzień tygodnia, cykl tygodni i okres ważności).
     */
    public function appliesOn(CarbonImmutable $day): bool
    {
        $day = $day->startOfDay();

        return $day->dayOfWeekIso === $this->weekday
            && $day->greaterThanOrEqualTo($this->valid_from->startOfDay())
            && ($this->valid_to === null || $day->lessThanOrEqualTo($this->valid_to->startOfDay()))
            && $this->cycle()->occursOn($day);
    }

    /**
     * Czy godzina rezerwacji należy do bloku grafiku: zwykła — początek w godzinach bloku; nadliczbowa — stoi w kolejce
     * po końcu tego bloku (ResourceBooking::overflowAfter()). Jednostki, zasobu, wykonawcy i dnia nie sprawdza.
     */
    public function holds(ResourceBooking $booking): bool
    {
        $after = $booking->overflowAfter();

        if ($after !== null) {
            return $after === $this->to();
        }

        $time = $booking->starts_at->format(DateFormat::TIME);

        return $time >= $this->from() && $time < $this->to();
    }

    /**
     * Długość slotu w dniu $day: z `resource_schedule_days`, gdy na ten dzień ją zmieniono (Calendar\QueueRetiming),
     * inaczej `slot_minutes` grafiku. Grafik bez slotów — null. Odczyt zapamiętany na tym obiekcie (wiele dni naraz —
     * preloadDays()).
     */
    public function slotMinutesOn(CarbonImmutable $day): ?int
    {
        if ($this->slot_minutes === null || $this->slot_minutes < 1 || ! $this->exists) {
            return $this->slot_minutes;
        }

        $date = $day->toDateString();

        if (! array_key_exists($date, $this->dayMinutes)) {
            $minutes = ResourceScheduleDay::query()->where(self::FOREIGN_KEY, $this->id)->whereDate(ResourceScheduleDay::DAY, $date)->value(ResourceScheduleDay::SLOT_MINUTES);
            $this->dayMinutes[$date] = is_numeric($minutes) ? (int) $minutes : null;
        }

        return $this->dayMinutes[$date] ?? $this->slot_minutes;
    }

    /**
     * Czy długość slotu w dniu $day jest zmieniona względem grafiku (slotMinutesOn()).
     */
    public function changedOn(CarbonImmutable $day): bool
    {
        return $this->slotMinutesOn($day) !== $this->slot_minutes;
    }

    /**
     * Wczytuje jednym zapytaniem długości slotu bloków $schedules w dniach od $from do $to (slotMinutesOn() bez zapytania
     * na każdy blok i dzień).
     *
     * @param iterable<ResourceSchedule> $schedules
     */
    public static function preloadDays(iterable $schedules, CarbonImmutable $from, CarbonImmutable $to): void
    {
        $byId = [];

        foreach ($schedules as $schedule) {
            $byId[$schedule->id] = $schedule;
        }

        if ($byId === []) {
            return;
        }

        $changed = [];

        $query = ResourceScheduleDay::query();
        $query->whereIn(self::FOREIGN_KEY, array_keys($byId));
        $query->whereDate(ResourceScheduleDay::DAY, '>=', $from->toDateString());
        $query->whereDate(ResourceScheduleDay::DAY, '<=', $to->toDateString());

        foreach ($query->get() as $entry) {
            $changed[$entry->schedule_id][$entry->day->toDateString()] = $entry->slot_minutes;
        }

        foreach ($byId as $id => $schedule) {
            for ($date = $from->startOfDay(); $date->lessThanOrEqualTo($to); $date = $date->addDay()) {
                $schedule->dayMinutes[$date->toDateString()] = $changed[$id][$date->toDateString()] ?? null;
            }
        }
    }

    /**
     * Zapomina wczytane długości slotu (po zmianie dnia przez Calendar\QueueRetiming).
     */
    public function forgetDays(): void
    {
        $this->dayMinutes = [];
    }

    /**
     * Minuty bloku po ostatnim pełnym slocie w dniu $day: długość bloku, która nie dzieli się przez długość slotu tego
     * dnia (slotMinutesOn(); np. 8:00–10:00 po 25 minut — 20 minut po slocie 9:15–9:40). Bez reszty i w grafiku bez
     * slotów — 0.
     */
    public function leftoverMinutes(CarbonImmutable $day): int
    {
        $slot = (int) $this->slotMinutesOn($day);

        return $slot < 1 ? 0 : $this->minutes() % $slot;
    }

    /**
     * Długość bloku w minutach.
     */
    public function minutes(): int
    {
        return max(0, self::minutesOf($this->ends_at) - self::minutesOf($this->starts_at));
    }

    /**
     * Początek kolejki rezerwacji nadliczbowych bloku w dniu $day: koniec ostatniego pełnego slotu. Reszta czasu bloku
     * (leftoverMinutes()) przypada pierwszej nadliczbowej; bez reszty — koniec bloku.
     */
    public function overflowStartsAt(CarbonImmutable $day): CarbonImmutable
    {
        return $day->startOfDay()->setTimeFromTimeString($this->ends_at)->subMinutes($this->leftoverMinutes($day));
    }

    /**
     * Czy rezerwacja nadliczbowa o godzinie $at zaczyna się w reszcie czasu bloku (overflowStartsAt() przed końcem
     * bloku) — pierwsze miejsce kolejki, mieszczące się jeszcze w czasie pracy wykonawcy.
     */
    public function startsInLeftover(CarbonImmutable $at): bool
    {
        return $this->leftoverMinutes($at) > 0 && $at->equalTo($this->overflowStartsAt($at));
    }

    /**
     * Godzina kolejnej rezerwacji nadliczbowej bloku w dniu $day: co długość slotu dnia (slotMinutesOn()) od początku kolejki (overflowStartsAt()
     * — koniec ostatniego pełnego slotu), pierwsze miejsce niezajęte przez rezerwacje nadliczbowe tego bloku spośród
     * $bookings (zajmujące termin, ta sama jednostka, zasób, wykonawca i dzień) — miejsce odwołanej wraca do kolejki jak
     * wolny slot.
     *
     * @param iterable<ResourceBooking> $bookings
     */
    public function nextOverflowAt(CarbonImmutable $day, iterable $bookings): CarbonImmutable
    {
        $at = $this->overflowStartsAt($day);
        $taken = [];

        foreach ($bookings as $booking) {
            if ($this->queuesOverflow($booking) && $booking->starts_at->isSameDay($at)) {
                $taken[$booking->starts_at->format(DateFormat::TIME)] = true;
            }
        }

        while (isset($taken[$at->format(DateFormat::TIME)])) {
            $at = $at->addMinutes(max(1, (int) $this->slotMinutesOn($at)));
        }

        return $at;
    }

    /**
     * Czy rezerwacja zajmuje miejsce w kolejce nadliczbowych tego bloku (ta sama jednostka, zasób i wykonawca).
     */
    private function queuesOverflow(ResourceBooking $booking): bool
    {
        return $booking->isOverflow()
            && in_array($booking->status, BookingStatus::occupying(), true)
            && $booking->organization_id === $this->organization_id
            && $booking->resource_id === $this->resource_id
            && $booking->sharesPerformer($this)
            && $this->holds($booking);
    }

    /**
     * Minuty od północy godziny „HH:MM[:SS]”.
     */
    private static function minutesOf(string $time): int
    {
        [$hours, $minutes] = array_map(intval(...), array_pad(explode(':', $time), 2, '0'));

        return $hours * 60 + $minutes;
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            Organization::FOREIGN_KEY => 'integer',
            OrganizationResource::FOREIGN_KEY => 'integer',
            self::PERFORMER_TYPE => 'string',
            self::PERFORMER_ID => 'integer',
            self::WEEKDAY => 'integer',
            self::STARTS_AT => 'string',
            self::ENDS_AT => 'string',
            self::SLOT_MINUTES => 'integer',
            self::WEEK_INTERVAL => 'integer',
            self::FILLS_GAPS => 'boolean',
            self::VALID_FROM => 'immutable_date',
            self::VALID_TO => 'immutable_date',
        ];
    }
}
