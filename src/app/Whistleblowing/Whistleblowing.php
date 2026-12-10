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

namespace Simplysmart\Polygon\Whistleblowing;

use Carbon\CarbonImmutable;
use Illuminate\Database\ConnectionInterface;
use Simplysmart\Polygon\Database\ColumnNames;
use Simplysmart\Polygon\Database\History;
use Simplysmart\Polygon\Enums\WhistleblowingStatus;
use Simplysmart\Polygon\Models\Organization;
use Simplysmart\Polygon\Models\WhistleblowerMessage;
use Simplysmart\Polygon\Models\WhistleblowerReport;

/**
 * Kanał zgłoszeń wewnętrznych (ustawa o ochronie sygnalistów, docs/baza-danych.md §25): przyjęcie zgłoszenia (numer
 * `SYG/RRRR/NNNN` kolejny w organizacji i roku, kod sprawy dla sygnalisty, termin potwierdzenia 7 dni i informacji
 * zwrotnej 3 miesiące), odczyt i odpowiedź sygnalisty przez kod sprawy, działania osoby przyjmującej zgłoszenia
 * (potwierdzenie, wiadomość, opis działań następczych, zamknięcie z informacją zwrotną — przechowywane 3 lata po roku
 * zamknięcia) i usunięcie zgłoszeń po terminie przechowywania razem z ich wierszami historii
 * (`polygon:whistleblowing:prune`).
 */
final readonly class Whistleblowing
{
    public const string NUMBER_PREFIX = 'SYG';

    public const int ACKNOWLEDGE_DAYS = 7;

    public const int FEEDBACK_MONTHS = 3;

    public const int RETENTION_YEARS = 3;

    /** Kolumna tabeli historii z id wiersza (Database\History). */
    private const string HISTORY_ROW = 'row_id';

    public function __construct(
        private ConnectionInterface $database,
        private CaseCodes $codes,
    ) {}

    /**
     * @return array{WhistleblowerReport, string} zgłoszenie i kod sprawy (do pokazania sygnaliście raz)
     */
    public function submit(Organization $organization, ReportData $data, ?CarbonImmutable $now = null): array
    {
        $now ??= CarbonImmutable::now();
        $code = $this->codes->generate();
        $report = $this->database->transaction(function () use ($organization, $data, $now, $code): WhistleblowerReport {
            $query = WhistleblowerReport::withTrashed();
            $query->where(Organization::FOREIGN_KEY, $organization->id)->whereYear(WhistleblowerReport::RECEIVED_AT, $now->year)->lockForUpdate();
            $number = $query->count() + 1;
            $report = (new WhistleblowerReport())->forceFill([
                Organization::FOREIGN_KEY => $organization->id,
                ColumnNames::NAME => sprintf('%s/%d/%04d', self::NUMBER_PREFIX, $now->year, $number),
                WhistleblowerReport::CASE_CODE_HASH => $this->codes->hash($code),
                WhistleblowerReport::CATEGORY => $data->category,
                WhistleblowerReport::DESCRIPTION => $data->description,
                WhistleblowerReport::CONCERNED_PERSON => $data->concernedPerson,
                WhistleblowerReport::REPORTER_NAME => $data->reporterName,
                WhistleblowerReport::REPORTER_CONTACT => $data->reporterContact,
                WhistleblowerReport::RECEIVED_AT => $now,
                WhistleblowerReport::ACKNOWLEDGE_DUE_AT => $now->addDays(self::ACKNOWLEDGE_DAYS),
                WhistleblowerReport::FEEDBACK_DUE_AT => $now->addMonthsNoOverflow(self::FEEDBACK_MONTHS),
            ]);
            $report->save();

            return $report;
        });

        return [$report, $code];
    }

    public function byCode(string $code): ?WhistleblowerReport
    {
        $query = WhistleblowerReport::query();
        $query->with('messages')->where(WhistleblowerReport::CASE_CODE_HASH, $this->codes->hash($code));

        return $query->first();
    }

    public function replyAsReporter(WhistleblowerReport $report, string $body): void
    {
        $this->message($report, $body, true);
    }

    public function replyAsHandler(WhistleblowerReport $report, string $body): void
    {
        $this->message($report, $body, false);
        $this->acknowledge($report);
    }

    public function acknowledge(WhistleblowerReport $report): void
    {
        if ($report->acknowledged_at === null) {
            $report->forceFill([WhistleblowerReport::ACKNOWLEDGED_AT => CarbonImmutable::now(), ColumnNames::STATUS => WhistleblowingStatus::Acknowledged])->save();
        }
    }

    public function followUp(WhistleblowerReport $report, string $text): void
    {
        $this->acknowledge($report);
        $report->forceFill([WhistleblowerReport::FOLLOW_UP => $text, ColumnNames::STATUS => WhistleblowingStatus::InProgress])->save();
    }

    /**
     * Zamknięcie z informacją zwrotną dla sygnalisty (widoczną pod kodem sprawy); przechowanie do końca roku
     * zamknięcia + RETENTION_YEARS lat.
     */
    public function close(WhistleblowerReport $report, string $feedback, ?CarbonImmutable $now = null): void
    {
        $now ??= CarbonImmutable::now();
        $this->acknowledge($report);
        $report->forceFill([
            WhistleblowerReport::FEEDBACK => $feedback,
            ColumnNames::STATUS => WhistleblowingStatus::Closed,
            WhistleblowerReport::CLOSED_AT => $now,
            WhistleblowerReport::RETAIN_UNTIL => $now->endOfYear()->addYears(self::RETENTION_YEARS)->toDateString(),
        ])->save();
    }

    /**
     * Usuwa (trwale, z wiadomościami) zgłoszenia po terminie przechowywania.
     */
    public function prune(?CarbonImmutable $today = null): int
    {
        $query = WhistleblowerReport::withTrashed();
        $query->whereNotNull(WhistleblowerReport::RETAIN_UNTIL)->where(WhistleblowerReport::RETAIN_UNTIL, '<', ($today ?? CarbonImmutable::today())->toDateString());
        $count = 0;
        foreach ($query->get() as $report) {
            $this->database->transaction(function () use ($report): void {
                $messageIds = $report->messages()->pluck(ColumnNames::ID)->all();
                $report->forceDelete();
                $this->database->table(History::tableFor(WhistleblowerReport::TABLE))->where(self::HISTORY_ROW, $report->id)->delete();
                $this->database->table(History::tableFor(WhistleblowerMessage::TABLE))->whereIn(self::HISTORY_ROW, $messageIds)->delete();
            });
            $count++;
        }

        return $count;
    }

    private function message(WhistleblowerReport $report, string $body, bool $fromReporter): void
    {
        (new WhistleblowerMessage())->forceFill([
            WhistleblowerReport::FOREIGN_KEY => $report->id,
            WhistleblowerMessage::FROM_REPORTER => $fromReporter,
            WhistleblowerMessage::BODY => $body,
        ])->save();
    }
}
