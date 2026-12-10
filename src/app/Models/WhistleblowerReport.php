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
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Simplysmart\Polygon\Database\ColumnNames;
use Simplysmart\Polygon\Enums\WhistleblowingCategory;
use Simplysmart\Polygon\Enums\WhistleblowingStatus;
use Simplysmart\Polygon\Models\Relations\BelongsToOrganization;

/**
 * Zgłoszenie sygnalisty w rejestrze zgłoszeń wewnętrznych organizacji (`whistleblower_reports`, docs/baza-danych.md
 * §25): `name` — numer `SYG/RRRR/NNNN`, skrót kodu sprawy (sam kod zna tylko sygnalista), dziedzina, stan, treść, dane
 * sygnalisty (puste — zgłoszenie anonimowe) i osoby, której dotyczy, opis działań następczych i informacji zwrotnej —
 * wszystko szyfrowane kluczem aplikacji; terminy potwierdzenia (7 dni) i informacji zwrotnej (3 miesiące), czasy
 * potwierdzenia i zamknięcia, data usunięcia (3 lata po roku zamknięcia). Wiadomości: `whistleblower_messages`.
 *
 * @property int $organization_id
 * @property string $case_code_hash
 * @property WhistleblowingCategory $category
 * @property WhistleblowingStatus $status
 * @property string $description
 * @property string|null $reporter_name
 * @property string|null $reporter_contact
 * @property string|null $concerned_person
 * @property string|null $follow_up
 * @property string|null $feedback
 * @property CarbonImmutable $received_at
 * @property CarbonImmutable $acknowledge_due_at
 * @property CarbonImmutable $feedback_due_at
 * @property CarbonImmutable|null $acknowledged_at
 * @property CarbonImmutable|null $closed_at
 * @property CarbonImmutable|null $retain_until
 * @property-read Collection<int, WhistleblowerMessage> $messages
 */
final class WhistleblowerReport extends DataModel
{
    use BelongsToOrganization;

    public const string TABLE = 'whistleblower_reports';

    public const string FOREIGN_KEY = 'whistleblower_report_id';

    public const string CASE_CODE_HASH = 'case_code_hash';

    public const string CATEGORY = 'category';

    public const string DESCRIPTION = 'description';

    public const int DESCRIPTION_MAX_LENGTH = 20000;

    public const string REPORTER_NAME = 'reporter_name';

    /** Adres do kontaktu (e-mail, telefon albo adres pocztowy) — dobrowolny. */
    public const string REPORTER_CONTACT = 'reporter_contact';

    public const string CONCERNED_PERSON = 'concerned_person';

    public const string FOLLOW_UP = 'follow_up';

    public const string FEEDBACK = 'feedback';

    public const string RECEIVED_AT = 'received_at';

    public const string ACKNOWLEDGE_DUE_AT = 'acknowledge_due_at';

    public const string FEEDBACK_DUE_AT = 'feedback_due_at';

    public const string ACKNOWLEDGED_AT = 'acknowledged_at';

    public const string CLOSED_AT = 'closed_at';

    public const string RETAIN_UNTIL = 'retain_until';

    protected $table = self::TABLE;

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [ColumnNames::STATUS => 'received', ColumnNames::IS_ACTIVE => true];

    /**
     * @var list<string>
     */
    protected $hidden = [self::CASE_CODE_HASH, self::DESCRIPTION, self::REPORTER_NAME, self::REPORTER_CONTACT, self::CONCERNED_PERSON, self::FOLLOW_UP, self::FEEDBACK];

    public function usesRecordStatus(): bool
    {
        return false;
    }

    public function anonymous(): bool
    {
        return $this->reporter_name === null && $this->reporter_contact === null;
    }

    /**
     * @return HasMany<WhistleblowerMessage, $this>
     */
    public function messages(): HasMany
    {
        return $this->hasMany(WhistleblowerMessage::class, self::FOREIGN_KEY);
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            Organization::FOREIGN_KEY => 'integer',
            self::CASE_CODE_HASH => 'string',
            self::CATEGORY => WhistleblowingCategory::class,
            ColumnNames::STATUS => WhistleblowingStatus::class,
            self::DESCRIPTION => 'encrypted',
            self::REPORTER_NAME => 'encrypted',
            self::REPORTER_CONTACT => 'encrypted',
            self::CONCERNED_PERSON => 'encrypted',
            self::FOLLOW_UP => 'encrypted',
            self::FEEDBACK => 'encrypted',
            self::RECEIVED_AT => 'immutable_datetime',
            self::ACKNOWLEDGE_DUE_AT => 'immutable_datetime',
            self::FEEDBACK_DUE_AT => 'immutable_datetime',
            self::ACKNOWLEDGED_AT => 'immutable_datetime',
            self::CLOSED_AT => 'immutable_datetime',
            self::RETAIN_UNTIL => 'immutable_date',
        ];
    }
}
