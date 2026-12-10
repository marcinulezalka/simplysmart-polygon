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

use Illuminate\Database\Eloquent\Model;

/**
 * Wiadomość w sprawie sygnalisty (`whistleblower_messages`): od sygnalisty (przez kod sprawy) albo od osoby
 * przyjmującej zgłoszenia, treść szyfrowana kluczem aplikacji. Jedyny kanał kontaktu ze zgłoszeniem anonimowym.
 *
 * @property int $id
 * @property int $whistleblower_report_id
 * @property bool $from_reporter
 * @property string $body
 * @property \Carbon\CarbonImmutable|null $created_at
 */
final class WhistleblowerMessage extends Model
{
    public const string TABLE = 'whistleblower_messages';

    public const string FROM_REPORTER = 'from_reporter';

    public const string BODY = 'body';

    public const int BODY_MAX_LENGTH = 5000;

    protected $table = self::TABLE;

    /**
     * @var list<string>
     */
    protected $hidden = [self::BODY];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'id' => 'integer',
            WhistleblowerReport::FOREIGN_KEY => 'integer',
            self::FROM_REPORTER => 'boolean',
            self::BODY => 'encrypted',
            'created_at' => 'immutable_datetime',
            'updated_at' => 'immutable_datetime',
        ];
    }
}
