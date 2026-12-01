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

namespace Simplysmart\Polygon\Tests\Integration\Calendar;

use Carbon\CarbonImmutable;
use DomainException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Simplysmart\Polygon\Calendar\BookingStatusChange;
use Simplysmart\Polygon\Calendar\BookSlot;
use Simplysmart\Polygon\Calendar\RoomTaken;
use Simplysmart\Polygon\Calendar\DayBookings;
use Simplysmart\Polygon\Calendar\FreeSlots;
use Simplysmart\Polygon\Calendar\QueueRetiming;
use Simplysmart\Polygon\Calendar\SaveSchedule;
use Simplysmart\Polygon\Calendar\ScheduleConflict;
use Simplysmart\Polygon\Calendar\ScheduleInput;
use Simplysmart\Polygon\Calendar\ScheduleRejected;
use Simplysmart\Polygon\Calendar\SlotUnavailable;
use Simplysmart\Polygon\Database\History;
use Simplysmart\Polygon\Database\IdSlots;
use Simplysmart\Polygon\Database\Seeders\CountriesSeeder;
use Simplysmart\Polygon\Database\Seeders\CurrenciesSeeder;
use Simplysmart\Polygon\Database\Seeders\HolidaysSeeder;
use Simplysmart\Polygon\Database\Seeders\OrganizationsSeeder;
use Simplysmart\Polygon\Enums\BookingStatus;
use Simplysmart\Polygon\Enums\RoomTakenBy;
use Simplysmart\Polygon\Models\Organization;
use Simplysmart\Polygon\Models\OrganizationResource;
use Simplysmart\Polygon\Models\ResourceBooking;
use Simplysmart\Polygon\Models\ResourceSchedule;
use Simplysmart\Polygon\Models\ResourceScheduleDay;
use Simplysmart\Polygon\Models\ZoneAccount;
use Simplysmart\Polygon\Queries\Organizations\OrganizationUnits;
use Simplysmart\Polygon\Tests\Integration\Zones\ZoneTestCase;
use Simplysmart\Polygon\Tests\Fixtures\Calendar\CalendarWeek;
use Simplysmart\Polygon\Tests\Fixtures\Zones\AlphaAccount;

/**
 * Kalendarz zasobów polygonu (`resource_schedules`, `resource_bookings`): standard tabel z historią, kolizje grafiku
 * (zasób, wykonawca, zasób obcej jednostki, okres ważności, błędny przedział), wolne sloty (miniony czas, zajęte przez
 * wykonawcę albo zasób, dzień wolny), rezerwacja zajętego slotu odrzucona, zmiany stanu, lista dnia, jednostki
 * organizacji oraz grafik z pliku instalacji (`organizations.<klucz>.schedule`, idempotentnie, błędne wpisy nic nie
 * zapisują). Wykonawcy to konta strefy testowej alpha.
 */
class CalendarTest extends ZoneTestCase
{
    private const string KIND = 'test.visit';

    private Organization $seat;

    private Organization $clinic;

    private Organization $sibling;

    private OrganizationResource $room;

    private OrganizationResource $siblingRoom;

    private ZoneAccount $doctor;

    protected function setUp(): void
    {
        parent::setUp();
        CarbonImmutable::setTestNow(CalendarWeek::at('07:00'));
        $this->seat = $this->organization('Siedziba');
        $this->clinic = $this->organization('Poradnia', ['parent_id' => $this->seat->id]);
        $this->sibling = $this->organization('Pracownia', ['parent_id' => $this->seat->id]);
        $this->room = $this->organizationResource($this->seat, 'Gabinet 1', 'G1');
        $this->siblingRoom = $this->organizationResource($this->sibling, 'Gabinet 2', 'G2');
        $this->doctor = $this->account(AlphaAccount::class, ['email' => 'lekarz@example.com', 'name' => 'Lekarz']);
    }

    public function test_calendar_tables_get_the_standard_with_history_and_user_ids(): void
    {
        $schedule = $this->save($this->input());
        $booking = $this->book('08:15');

        foreach ([ResourceSchedule::TABLE, ResourceBooking::TABLE] as $table) {
            $this->assertTrue(Schema::hasTable(History::tableFor($table)), $table);
            $this->assertSame(1, DB::table(History::tableFor($table))->where('action', 'insert')->count(), $table);
        }

        $this->assertSame([IdSlots::FIRST_USER_ID, IdSlots::FIRST_USER_ID], [$schedule->id, $booking->id]);
        $this->assertSame(['08:00–09:00', true], [$schedule->name, $schedule->performer?->is($this->doctor)]);
        $this->assertSame([BookingStatus::Booked, self::KIND, '08:15', '08:30'], [$booking->status, $booking->kind, $booking->starts_at->format('H:i'), $booking->ends_at->format('H:i')]);
    }

    public function test_schedule_conflicts(): void
    {
        $this->save($this->input());
        $other = $this->account(AlphaAccount::class, ['email' => 'drugi@example.com', 'name' => 'Drugi']);
        $ownRoom = $this->organizationResource($this->clinic, 'Gabinet 3', 'G3');

        $this->assertConflicts([ScheduleConflict::ResourceTaken], $this->input(performer: $other, startsAt: '08:45', endsAt: '10:00'));
        $this->assertConflicts([ScheduleConflict::PerformerBusy], $this->input(resourceId: $ownRoom->id, startsAt: '08:30'));
        $this->assertConflicts([ScheduleConflict::ResourceUnavailable], $this->input(performer: $other, resourceId: $this->siblingRoom->id, weekday: 2));
        $this->assertConflicts([ScheduleConflict::InvalidRange], $this->input(weekday: 4, endsAt: '08:10'));

        $this->save($this->input(weekday: 5, validTo: '2026-12-31'));
        $this->save($this->input(performer: $other, weekday: 5, validFrom: '2027-01-01'));
        $this->assertSame(3, ResourceSchedule::query()->count(), 'W kolejnym okresie ważności zasób może przejąć inny wykonawca.');
    }

    public function test_free_slots_keep_today_whole_and_skip_past_days_taken_slots_and_days_off(): void
    {
        $this->seed([CurrenciesSeeder::class, CountriesSeeder::class, HolidaysSeeder::class]);
        $this->save($this->input());
        $this->save($this->input(weekday: 3));
        $slots = $this->app->make(FreeSlots::class);
        CarbonImmutable::setTestNow(CalendarWeek::at('08:20'));

        $this->assertSame(['08:00', '08:15', '08:30', '08:45'], $this->times(CalendarWeek::MONDAY), 'Dziś — cały grafik, także sloty, których godzina już minęła.');
        $this->book('08:00');
        $this->book('08:45');
        $this->assertSame(['08:15', '08:30'], $this->times(CalendarWeek::MONDAY));
        CarbonImmutable::setTestNow(CarbonImmutable::parse('2026-11-10 07:00'));
        $this->assertSame([], $this->times(CalendarWeek::MONDAY), 'Dzień miniony — brak terminów.');
        CarbonImmutable::setTestNow(CalendarWeek::at('08:20'));
        $this->assertSame([], $slots->on($this->clinic, $this->doctor, CarbonImmutable::parse('2026-11-11')), 'Święto Niepodległości to dzień wolny.');
        $this->assertCount(4, $slots->on($this->clinic, $this->doctor, CarbonImmutable::parse('2026-11-18')));
        $this->assertSame([], $slots->on($this->sibling, $this->doctor, CarbonImmutable::parse(CalendarWeek::MONDAY)));
        $this->assertSame([CalendarWeek::MONDAY, '2026-11-16', '2026-11-18'], array_map(static fn(CarbonImmutable $day): string => $day->toDateString(), $slots->days($this->clinic, $this->doctor, CarbonImmutable::parse(CalendarWeek::MONDAY), 10)));
    }

    public function test_free_slots_of_a_period_load_the_calendar_once_whatever_its_length(): void
    {
        $this->seed([CurrenciesSeeder::class, CountriesSeeder::class, HolidaysSeeder::class]);
        $this->save($this->input());
        $this->save($this->input(weekday: 3));
        CarbonImmutable::setTestNow(CalendarWeek::at('07:00'));
        $slots = $this->app->make(FreeSlots::class);
        $monday = CarbonImmutable::parse(CalendarWeek::MONDAY);

        DB::enableQueryLog();
        $slots->between($this->clinic, $this->doctor, $monday, $monday);
        $oneDay = count(DB::getQueryLog());
        DB::flushQueryLog();
        $fourWeeks = $slots->between($this->clinic, $this->doctor, $monday, $monday->addDays(27));
        $this->assertSame($oneDay, count(DB::getQueryLog()), 'Okres czterech tygodni — tyle samo zapytań co jeden dzień.');
        DB::disableQueryLog();

        $this->assertSame([CalendarWeek::MONDAY, '2026-11-16', '2026-11-18', '2026-11-23', '2026-11-25', '2026-11-30', '2026-12-02'], array_keys($fourWeeks), 'Poniedziałki i środy bez Święta Niepodległości (śr 11 listopada).');
        $this->assertCount(4, $fourWeeks['2026-11-18']);
    }

    public function test_the_schedule_and_the_booking_name_their_performer(): void
    {
        $schedule = $this->save($this->input());
        $booking = $this->book('08:15');
        $foreign = (new ResourceBooking())->forceFill([
            'name' => 'wykonawca spoza kont', 'status' => BookingStatus::Booked, 'organization_id' => $this->clinic->id, 'resource_id' => $this->siblingRoom->id,
            'performer_type' => $this->clinic->getMorphClass(), 'performer_id' => $this->clinic->id, 'kind' => self::KIND,
            'starts_at' => CalendarWeek::MONDAY . ' 10:00', 'ends_at' => CalendarWeek::MONDAY . ' 10:15',
        ]);

        $this->assertTrue($this->doctor->is($schedule->performerAccount()));
        $this->assertSame('Lekarz', $schedule->performerName());
        $this->assertTrue($this->doctor->is($booking->performerAccount()));
        $this->assertSame('Lekarz', $booking->performerName());
        $this->assertNull($foreign->performerAccount());
        $this->assertSame('', $foreign->performerName());
    }

    public function test_a_resource_booked_by_another_performer_is_not_free_and_a_taken_slot_is_rejected(): void
    {
        $this->save($this->input());
        $other = $this->account(AlphaAccount::class, ['email' => 'drugi@example.com', 'name' => 'Drugi']);
        (new ResourceBooking())->forceFill([
            'name' => 'starsza rezerwacja', 'status' => BookingStatus::Booked, 'organization_id' => $this->sibling->id, 'resource_id' => $this->room->id,
            'performer_type' => $other->getMorphClass(), 'performer_id' => $other->id, 'kind' => self::KIND,
            'starts_at' => CalendarWeek::MONDAY . ' 08:15', 'ends_at' => CalendarWeek::MONDAY . ' 08:30',
        ])->save();

        $this->assertSame(['08:00', '08:30', '08:45'], $this->times(CalendarWeek::MONDAY));
        $this->book('08:30');
        $this->expectException(SlotUnavailable::class);
        $this->book('08:30');
    }

    public function test_an_overflow_booking_goes_to_the_end_of_the_block_without_taking_a_slot(): void
    {
        $this->save($this->input());
        $this->save($this->input(startsAt: '09:00', endsAt: '10:00'));
        $book = $this->app->make(BookSlot::class);
        $first = $book->bookOverflow($this->clinic, $this->doctor, CalendarWeek::at('09:00'), self::KIND);
        $second = $book->bookOverflow($this->clinic, $this->doctor, CalendarWeek::at('09:00'), self::KIND);

        $this->assertTrue($first->isOverflow());
        $this->assertSame([CalendarWeek::MONDAY . ' 09:00', '09:15'], [$first->starts_at->format('Y-m-d H:i'), $first->ends_at->format('H:i')]);
        $this->assertSame(['09:15', '09:30', '09:00'], [$second->starts_at->format('H:i'), $second->ends_at->format('H:i'), $second->overflowAfter()], 'Kolejna nadliczbowa — slot później, w kolejce bloku 08:00–09:00.');
        $this->assertSame($this->room->id, $second->resource_id);
        $this->assertFalse($this->book('08:15')->isOverflow());
        $this->assertSame(['08:00', '08:30', '08:45', '09:00', '09:15', '09:30', '09:45'], $this->times(CalendarWeek::MONDAY), 'Nadliczbowe nie zajmują slotów, także pierwszego slotu następnego bloku.');

        $this->expectException(SlotUnavailable::class);
        $book->bookOverflow($this->clinic, $this->doctor, CalendarWeek::at('08:30'), self::KIND);
    }

    public function test_an_instant_booking_takes_its_own_time_off_the_grid_and_blocks_the_slot_it_covers(): void
    {
        $this->save($this->input());
        $instant = $this->app->make(BookSlot::class)->bookInstant($this->clinic, $this->doctor, $this->room->id, CalendarWeek::at('08:20'), 15, self::KIND);

        $this->assertTrue($instant->isInstant());
        $this->assertFalse($instant->isOverflow());
        $this->assertSame([CalendarWeek::MONDAY . ' 08:20', '08:35', $this->room->id], [$instant->starts_at->format('Y-m-d H:i'), $instant->ends_at->format('H:i'), $instant->resource_id]);
        $this->assertSame(['08:00', '08:45'], $this->times(CalendarWeek::MONDAY), 'Od ręki zajmuje swój czas — sloty 08:15 i 08:30 nie są wolne.');
        $this->assertTrue($this->app->make(BookSlot::class)->bookInstant($this->clinic, $this->doctor, $this->room->id, CalendarWeek::at('18:00'), 15, self::KIND)->isInstant(), 'Także poza godzinami grafiku.');
    }

    public function test_time_left_after_the_last_full_slot_goes_to_the_first_overflow_booking(): void
    {
        $block = $this->save($this->input(startsAt: '08:00', endsAt: '10:00', slotMinutes: 25));
        $book = $this->app->make(BookSlot::class);

        $this->assertSame(['08:00', '08:25', '08:50', '09:15'], $this->times(CalendarWeek::MONDAY));
        $this->assertSame([20, '09:40'], [$block->leftoverMinutes(CalendarWeek::at('00:00')), $block->overflowStartsAt(CalendarWeek::at('00:00'))->format('H:i')]);

        $leftover = $book->bookOverflow($this->clinic, $this->doctor, CalendarWeek::at('10:00'), self::KIND, leftoverOnly: true);
        $this->assertSame(['09:40', '10:05', '10:00'], [$leftover->starts_at->format('H:i'), $leftover->ends_at->format('H:i'), $leftover->overflowAfter()]);
        $this->assertSame('10:05', $book->bookOverflow($this->clinic, $this->doctor, CalendarWeek::at('10:00'), self::KIND)->starts_at->format('H:i'), 'Kolejne nadliczbowe co slot po reszcie czasu.');

        $this->expectException(SlotUnavailable::class);
        $book->bookOverflow($this->clinic, $this->doctor, CalendarWeek::at('10:00'), self::KIND, leftoverOnly: true);
    }

    public function test_a_block_without_time_left_keeps_its_queue_at_the_block_end_and_has_no_leftover_place(): void
    {
        $block = $this->save($this->input());

        $this->assertSame([0, '09:00'], [$block->leftoverMinutes(CalendarWeek::at('00:00')), $block->overflowStartsAt(CalendarWeek::at('00:00'))->format('H:i')]);

        $this->expectException(SlotUnavailable::class);
        $this->app->make(BookSlot::class)->bookOverflow($this->clinic, $this->doctor, CalendarWeek::at('09:00'), self::KIND, leftoverOnly: true);
    }

    public function test_a_shorter_slot_for_the_day_moves_the_queue_by_its_places_and_pulls_an_overflow_into_the_block(): void
    {
        $block = $this->save($this->input(slotMinutes: 20));
        $first = $this->book('08:00');
        $third = $this->book('08:40');
        $overflow = $this->app->make(BookSlot::class)->bookOverflow($this->clinic, $this->doctor, CalendarWeek::at('09:00'), self::KIND);

        $moved = $this->retime(15);

        $this->assertSame(['08:00', '08:15'], [$first->refresh()->starts_at->format('H:i'), $first->ends_at->format('H:i')]);
        $this->assertSame(['08:30', '08:45'], [$third->refresh()->starts_at->format('H:i'), $third->ends_at->format('H:i')], 'Miejsce 3 w kolejce — trzeci slot po 15 min.');
        $this->assertSame(['08:45', false], [$overflow->refresh()->starts_at->format('H:i'), $overflow->isOverflow()], 'Nadliczbowa mieści się w czwartym slocie bloku.');
        $this->assertCount(2, $moved, 'Pierwsza wizyta zmienia tylko koniec — nie liczy się jako przesunięta.');
        $this->assertSame(['08:15'], $this->times(CalendarWeek::MONDAY));
        $this->assertSame(15, ResourceScheduleDay::query()->sole()->slot_minutes);
        $this->assertSame([15, 20], [ResourceSchedule::query()->sole()->slotMinutesOn(CalendarWeek::at('00:00')), $block->refresh()->slotMinutesOn(CalendarWeek::at('00:00', CalendarWeek::TUESDAY))], 'Zmiana tylko w tym dniu.');

        $this->retime(20);
        $this->assertSame(0, ResourceScheduleDay::query()->count(), 'Długość z grafiku — bez wpisu dnia.');
    }

    public function test_a_longer_slot_for_the_day_turns_places_beyond_the_block_into_overflow_and_keeps_chosen_bookings(): void
    {
        $this->save($this->input());
        $bookings = array_map($this->book(...), ['08:00', '08:15', '08:30', '08:45']);

        $this->retime(20, static fn(ResourceBooking $booking): bool => $booking->is($bookings[1]));

        $this->assertSame(
            [['08:00', '08:20', false], ['08:15', '08:30', false], ['08:40', '09:00', false], ['09:00', '09:20', true]],
            array_map(static fn(ResourceBooking $booking): array => [$booking->refresh()->starts_at->format('H:i'), $booking->ends_at->format('H:i'), $booking->isOverflow()], $bookings),
        );
        $this->assertSame('09:00', $bookings[3]->overflowAfter());
    }

    public function test_a_permanent_slot_change_retimes_every_future_day_except_one_with_its_own_length(): void
    {
        $block = $this->save($this->input());
        $nextMonday = '2026-11-16';
        $ownDay = '2026-11-23';
        $today = $this->book('08:15');
        $next = $this->app->make(BookSlot::class)->book($this->clinic, $this->doctor, CalendarWeek::at('08:30', $nextMonday), self::KIND);
        $own = $this->app->make(BookSlot::class)->book($this->clinic, $this->doctor, CalendarWeek::at('08:15', $ownDay), self::KIND);
        $retiming = $this->app->make(QueueRetiming::class);
        $retiming->retimeBlock($block, CalendarWeek::at('00:00', $ownDay), 10, static fn(ResourceBooking $booking): bool => false);

        $moved = $retiming->retimeFuture($block, 20, static fn(ResourceBooking $booking): bool => false);
        $block = $this->app->make(SaveSchedule::class)->save(new ScheduleInput($this->clinic->id, $this->room->id, $this->doctor, 1, '08:00', '09:00', 20, CarbonImmutable::parse(CalendarWeek::MONDAY)), $block);
        $retiming->forgetMatchingDays($block);

        $this->assertCount(2, $moved);
        $this->assertSame(['08:20', '08:40', '08:10'], [$today->refresh()->starts_at->format('H:i'), $next->refresh()->starts_at->format('H:i'), $own->refresh()->starts_at->format('H:i')]);
        $this->assertSame([$ownDay], ResourceScheduleDay::query()->get()->map(static fn(ResourceScheduleDay $day): string => $day->day->toDateString())->all(), 'Zostaje tylko dzień z własną długością.');
        $this->assertSame([20, 10], [$block->slotMinutesOn(CalendarWeek::at('00:00', $nextMonday)), $block->slotMinutesOn(CalendarWeek::at('00:00', $ownDay))]);

        $this->expectException(SlotUnavailable::class);
        $retiming->retimeBlock($block, CalendarWeek::at('00:00', CalendarWeek::TUESDAY), 10, static fn(ResourceBooking $booking): bool => false);
    }

    public function test_a_permanent_slot_change_from_a_later_day_keeps_the_earlier_days_at_the_old_length(): void
    {
        $block = $this->save($this->input());
        $nextMonday = '2026-11-16';
        $today = $this->book('08:15');
        $next = $this->app->make(BookSlot::class)->book($this->clinic, $this->doctor, CalendarWeek::at('08:30', $nextMonday), self::KIND);
        $retiming = $this->app->make(QueueRetiming::class);

        $retiming->retimeFuture($block, 20, static fn(ResourceBooking $booking): bool => false, CalendarWeek::at('00:00', $nextMonday));
        $block = $this->app->make(SaveSchedule::class)->save(new ScheduleInput($this->clinic->id, $this->room->id, $this->doctor, 1, '08:00', '09:00', 20, CarbonImmutable::parse(CalendarWeek::MONDAY)), $block);
        $retiming->forgetMatchingDays($block);

        $this->assertSame(['08:15', '08:40'], [$today->refresh()->starts_at->format('H:i'), $next->refresh()->starts_at->format('H:i')]);
        $this->assertSame([15, 20, 20], [$block->slotMinutesOn(CalendarWeek::at('00:00')), $block->slotMinutesOn(CalendarWeek::at('00:00', $nextMonday)), $block->slotMinutesOn(CalendarWeek::at('00:00', '2026-11-23'))]);
    }

    public function test_blocks_from_a_day_cover_every_weekday_of_the_performer_still_valid(): void
    {
        $monday = $this->save($this->input());
        $wednesday = $this->save($this->input(weekday: 3, startsAt: '10:00', endsAt: '11:00'));
        $this->save($this->input(weekday: 2, validTo: '2026-11-10'));
        $this->save(new ScheduleInput($this->clinic->id, $this->room->id, $this->doctor, 4, '08:00', '09:00', 15, CarbonImmutable::parse(CalendarWeek::MONDAY), fillsGaps: true));

        $blocks = $this->app->make(FreeSlots::class)->blocksFrom($this->clinic, $this->doctor, CalendarWeek::at('00:00', '2026-11-11'));

        $this->assertSame([$monday->id, $wednesday->id], array_map(static fn(ResourceSchedule $block): int => $block->id, $blocks), 'Bez wtorku zakończonego 10.11 i grafiku na żądanie.');
    }

    public function test_the_queue_of_a_past_day_or_with_a_slot_longer_than_the_block_is_not_retimed(): void
    {
        $this->save($this->input());

        try {
            $this->retime(61);
            $this->fail('Slot dłuższy niż blok powinien zostać odrzucony.');
        } catch (ScheduleRejected $rejected) {
            $this->assertSame([ScheduleConflict::InvalidRange], $rejected->conflicts);
        }

        CarbonImmutable::setTestNow(CalendarWeek::at('07:00', CalendarWeek::TUESDAY));
        $this->expectException(SlotUnavailable::class);
        $this->retime(10);
    }

    public function test_a_cancelled_overflow_frees_its_place_in_the_queue_and_the_room_check_follows_the_queue(): void
    {
        $block = $this->save($this->input());
        $other = $this->account(AlphaAccount::class, ['email' => 'drugi@example.com', 'name' => 'Drugi']);
        $this->save($this->input($other, startsAt: '09:30', endsAt: '10:00'));
        $book = $this->app->make(BookSlot::class);
        $slots = $this->app->make(FreeSlots::class);
        $first = $book->bookOverflow($this->clinic, $this->doctor, CalendarWeek::at('09:00'), self::KIND);
        $this->assertNull($slots->roomTakenAfter($this->clinic, $block, CarbonImmutable::parse(CalendarWeek::MONDAY)), 'Kolejna nadliczbowa o 09:15 — gabinet wolny.');

        $book->bookOverflow($this->clinic, $this->doctor, CalendarWeek::at('09:00'), self::KIND);
        $taken = $slots->roomTakenAfter($this->clinic, $block, CalendarWeek::at('00:00'));
        $this->assertInstanceOf(RoomTaken::class, $taken, 'Kolejna nadliczbowa o 09:30 — gabinet zajęty.');
        $this->assertSame('09:30', $taken->from->format('H:i'));

        $this->app->make(BookingStatusChange::class)->change($first, BookingStatus::Cancelled, $this->doctor);
        $this->assertSame('09:00', $slots->nextOverflow($block, CalendarWeek::at('00:00'))->format('H:i'), 'Miejsce odwołanej wraca do kolejki.');
        $this->assertSame('09:00', $book->bookOverflow($this->clinic, $this->doctor, CalendarWeek::at('09:00'), self::KIND)->starts_at->format('H:i'));
    }

    public function test_a_schedule_with_a_future_overflow_booking_cannot_be_deleted(): void
    {
        $schedule = $this->save($this->input());
        $this->app->make(BookSlot::class)->bookOverflow($this->clinic, $this->doctor, CalendarWeek::at('09:00'), self::KIND);
        $this->app->make(BookSlot::class)->bookOverflow($this->clinic, $this->doctor, CalendarWeek::at('09:00'), self::KIND);

        $this->expectException(ScheduleRejected::class);
        $this->app->make(SaveSchedule::class)->delete($schedule);
    }

    public function test_the_repair_command_gives_overflow_bookings_from_before_the_queue_their_own_times(): void
    {
        $this->save($this->input());
        $queued = $this->app->make(BookSlot::class)->bookOverflow($this->clinic, $this->doctor, CalendarWeek::at('09:00'), self::KIND);
        $legacy = [];

        foreach ([1, 2] as $index) {
            $booking = $queued->replicate(['token']);
            $booking->forceFill([
                'name' => CalendarWeek::MONDAY . ' 09:00',
                'starts_at' => CalendarWeek::at('09:00'),
                'ends_at' => CalendarWeek::at('09:00'),
                'json_attributes' => [ResourceBooking::OVERFLOW => true],
            ])->save();
            $legacy[$index] = $booking;
        }

        $this->command('polygon:calendar:overflow-repair')->assertSuccessful();
        $times = static fn(ResourceBooking $booking): array => [$booking->refresh()->starts_at->format('H:i'), $booking->ends_at->format('H:i'), $booking->overflowAfter()];

        $this->assertSame(['09:00', '09:15', '09:00'], $times($queued), 'Rezerwacja już w kolejce zostaje na miejscu.');
        $this->assertSame(['09:15', '09:30', '09:00'], $times($legacy[1]));
        $this->assertSame(['09:30', '09:45', '09:00'], $times($legacy[2]));
        $this->command('polygon:calendar:overflow-repair')->expectsOutputToContain('Nowe godziny: 0')->assertSuccessful();
    }

    public function test_the_room_after_a_block_is_taken_by_another_schedule_or_free(): void
    {
        $block = $this->save($this->input());
        $slots = $this->app->make(FreeSlots::class);
        $free = $slots->roomTakenAfter($this->clinic, $block, CarbonImmutable::parse(CalendarWeek::MONDAY));
        $this->assertNull($free);

        $other = $this->account(AlphaAccount::class, ['email' => 'drugi@example.com', 'name' => 'Drugi']);
        $this->save($this->input($other, startsAt: '09:00', endsAt: '10:00'));
        $taken = $slots->roomTakenAfter($this->clinic, $block, CalendarWeek::at('00:00'));

        $this->assertInstanceOf(RoomTaken::class, $taken);
        $this->assertSame(RoomTakenBy::Schedule, $taken->by);
        $this->assertSame('09:00', $taken->from->format('H:i'));
        $this->assertTrue($other->is($taken->performer));
        $this->assertNull($slots->roomTakenAfter($this->clinic, $block, CarbonImmutable::parse('2026-11-10')), 'Inny dzień tygodnia — gabinet wolny.');
    }

    public function test_an_overflow_booking_after_today_block_end_but_not_on_a_past_day(): void
    {
        $this->save($this->input());
        CarbonImmutable::setTestNow(CalendarWeek::at('09:30'));
        $booking = $this->app->make(BookSlot::class)->bookOverflow($this->clinic, $this->doctor, CalendarWeek::at('09:00'), self::KIND);
        $this->assertTrue($booking->isOverflow(), 'Dziś — także po końcu bloku.');

        CarbonImmutable::setTestNow(CarbonImmutable::parse('2026-11-10 07:00'));
        $this->expectException(SlotUnavailable::class);
        $this->app->make(BookSlot::class)->bookOverflow($this->clinic, $this->doctor, CalendarWeek::at('09:00'), self::KIND);
    }

    public function test_status_changes_and_the_day_list(): void
    {
        $this->save($this->input());
        $booking = $this->book('08:15');
        $change = $this->app->make(BookingStatusChange::class);

        $change->change($booking, BookingStatus::Confirmed, $this->doctor);
        $this->assertSame([BookingStatus::Confirmed, $this->doctor->id, CalendarWeek::MONDAY . ' 07:00'], [$booking->refresh()->status, $booking->confirmed_by_id, $booking->confirmed_at?->format('Y-m-d H:i')]);
        $this->assertSame([$booking->id], $this->app->make(DayBookings::class)->of([$this->clinic->id], CarbonImmutable::parse(CalendarWeek::MONDAY), self::KIND)->modelKeys());
        $this->assertSame([], $this->app->make(DayBookings::class)->of([$this->clinic->id], CarbonImmutable::parse(CalendarWeek::MONDAY), 'other.kind')->all());
        $change->change($booking, BookingStatus::Cancelled, $this->doctor);
        $this->assertContains('08:15', $this->times(CalendarWeek::MONDAY), 'Odwołana rezerwacja zwalnia termin.');

        $this->expectException(DomainException::class);
        $change->change($booking, BookingStatus::Confirmed, $this->doctor);
    }

    public function test_a_completed_booking_keeps_its_slot_and_is_final(): void
    {
        $this->save($this->input());
        $booking = $this->book('08:15');
        $change = $this->app->make(BookingStatusChange::class);

        $change->change($booking, BookingStatus::Confirmed, $this->doctor);
        $change->change($booking, BookingStatus::Completed, $this->doctor);
        $this->assertSame(BookingStatus::Completed, $booking->refresh()->status);
        $this->assertNotContains('08:15', $this->times(CalendarWeek::MONDAY), 'Wykonana wizyta dalej zajmuje termin.');
        $this->assertTrue(BookingStatus::Booked->allows(BookingStatus::Completed));
        $this->assertSame('wykonana', BookingStatus::Completed->label());

        $this->expectException(DomainException::class);
        $change->change($booking, BookingStatus::Cancelled, $this->doctor);
    }

    public function test_a_schedule_with_future_bookings_cannot_be_deleted(): void
    {
        $schedule = $this->save($this->input());
        $this->book('08:15');

        $this->expectException(ScheduleRejected::class);
        $this->app->make(SaveSchedule::class)->delete($schedule);
    }

    public function test_units_of_an_organization(): void
    {
        $this->organization('Zamknięta', ['parent_id' => $this->seat->id, 'is_active' => false]);

        $this->assertSame(['Siedziba', 'Poradnia', 'Pracownia'], $this->app->make(OrganizationUnits::class)->of($this->seat)->pluck('name')->all());
        $this->assertSame(['Poradnia'], $this->app->make(OrganizationUnits::class)->of($this->clinic)->pluck('name')->all());
    }

    public function test_install_files_create_the_schedule_once(): void
    {
        $this->seed(OrganizationsSeeder::class);
        config(['polygon.install.files' => [$this->installFile($this->scheduleFile())]]);

        $this->command('polygon:install')->expectsOutputToContain('Grafik założony: Anna · Poradnia ·')->assertSuccessful();
        $this->command('polygon:install')->expectsOutputToContain('Grafik już istnieje: Anna · Poradnia ·')->assertSuccessful();

        $schedule = ResourceSchedule::query()->sole();
        $this->assertSame([2, '13:30:00', '15:30:00', 15, CarbonImmutable::today()->toDateString()], [$schedule->weekday, $schedule->starts_at, $schedule->ends_at, $schedule->slot_minutes, $schedule->valid_from->toDateString()]);
        $this->assertSame(['Anna', 'Gabinet A'], [$schedule->performer?->name, $schedule->resource?->name]);
    }

    public function test_invalid_schedule_entries_write_nothing(): void
    {
        $this->seed(OrganizationsSeeder::class);
        $entry = ['resource' => 'gabinet-a', 'performer' => ['zone' => 'alpha', 'email' => 'anna@example.com'], 'weekday' => 2, 'from' => '13:30', 'to' => '15:30', 'slot' => 15];
        $broken = [
            'unknown resource' => [['resource' => 'missing'] + $entry],
            'unknown account' => [['performer' => ['zone' => 'alpha', 'email' => 'nikt@example.com']] + $entry],
            'unknown zone' => [['performer' => ['zone' => 'missing', 'email' => 'anna@example.com']] + $entry],
            'bad weekday' => [['weekday' => 8] + $entry],
            'reversed hours' => [['from' => '15:30', 'to' => '13:30'] + $entry],
            'unknown field' => [['room' => 'x'] + $entry],
            'collision' => [$entry, ['from' => '14:00', 'to' => '16:00'] + $entry],
        ];

        foreach ($broken as $case => $schedule) {
            config(['polygon.install.files' => [$this->installFile($this->scheduleFile($schedule))]]);

            $this->command('polygon:install')->assertFailed();

            $this->assertSame(0, ResourceSchedule::query()->count(), $case);
            $this->assertSame(0, OrganizationResource::query()->where('name', 'Gabinet A')->count(), $case);
        }
    }

    /**
     * Plik: siedziba z gabinetem A, poradnia pod nią z grafikiem konta Anna (strefa alpha) we wtorki 13:30–15:30.
     *
     * @param list<array<string, mixed>>|null $schedule
     *
     * @return array<string, mixed>
     */
    private function scheduleFile(?array $schedule = null): array
    {
        return [
            'organizations' => [
                'seat' => ['name' => 'Siedziba', 'resources' => [['key' => 'gabinet-a', 'name' => 'Gabinet A', 'code' => 'GA']]],
                'clinic' => ['name' => 'Poradnia', 'parent' => 'seat', 'schedule' => $schedule ?? [
                    ['resource' => 'gabinet-a', 'performer' => ['zone' => 'alpha', 'email' => 'Anna@Example.com'], 'weekday' => 2, 'from' => '13:30', 'to' => '15:30', 'slot' => 15],
                ]],
            ],
            'zones' => ['alpha' => ['accounts' => [['email' => 'anna@example.com', 'name' => 'Anna', 'organizations' => ['clinic' => []]]]]],
        ];
    }

    /**
     * @param list<ScheduleConflict> $expected
     */
    private function assertConflicts(array $expected, ScheduleInput $input): void
    {
        try {
            $this->save($input);
            $this->fail('Grafik powinien zostać odrzucony.');
        } catch (ScheduleRejected $rejected) {
            $this->assertSame($expected, $rejected->conflicts);
        }
    }

    private function input(?ZoneAccount $performer = null, ?int $resourceId = null, int $weekday = 1, string $startsAt = '08:00', string $endsAt = '09:00', string $validFrom = CalendarWeek::MONDAY, ?string $validTo = null, int $slotMinutes = 15): ScheduleInput
    {
        return new ScheduleInput($this->clinic->id, $resourceId ?? $this->room->id, $performer ?? $this->doctor, $weekday, $startsAt, $endsAt, $slotMinutes, CarbonImmutable::parse($validFrom), $validTo === null ? null : CarbonImmutable::parse($validTo));
    }

    /**
     * Przeliczenie kolejki lekarza w poniedziałek na $minutes minut.
     *
     * @param (\Closure(ResourceBooking): bool)|null $keeps
     *
     * @return list<ResourceBooking>
     */
    private function retime(int $minutes, ?\Closure $keeps = null): array
    {
        return $this->app->make(QueueRetiming::class)->retime($this->clinic, $this->doctor, CalendarWeek::at('00:00'), $minutes, $keeps ?? static fn(ResourceBooking $booking): bool => false);
    }

    private function save(ScheduleInput $input): ResourceSchedule
    {
        return $this->app->make(SaveSchedule::class)->save($input);
    }

    private function book(string $time): ResourceBooking
    {
        return $this->app->make(BookSlot::class)->book($this->clinic, $this->doctor, CalendarWeek::at($time), self::KIND);
    }

    /**
     * @return list<string>
     */
    private function times(string $day): array
    {
        return array_map(static fn($slot): string => $slot->startsAt->format('H:i'), $this->app->make(FreeSlots::class)->on($this->clinic, $this->doctor, CarbonImmutable::parse($day)));
    }
}
