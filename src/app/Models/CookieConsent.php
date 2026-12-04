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
use Illuminate\Database\Eloquent\Model;
use Simplysmart\Polygon\Enums\ConsentDecision;

/**
 * Wpis rejestru zgód na cookies (tabela `cookie_consents`): tylko dopisywanie, bez kolumn standardowych i historii,
 * bez IP i danych osobowych — losowy identyfikator zgody z ciasteczka (Consent\ConsentCookie), wersja schematu zgody,
 * decyzja i kategorie. Starsze niż `polygon.consent.retention_days` usuwa `polygon:consent:prune`.
 *
 * @property int $id
 * @property CarbonImmutable $recorded_at
 * @property string $consent_id
 * @property int $version
 * @property ConsentDecision $decision
 * @property list<string> $categories
 */
final class CookieConsent extends Model
{
    public const string TABLE = 'cookie_consents';

    public const string RECORDED_AT = 'recorded_at';

    public const string CONSENT_ID = 'consent_id';

    public const string VERSION = 'version';

    public const string DECISION = 'decision';

    public const string CATEGORIES = 'categories';

    public $timestamps = false;

    protected $table = self::TABLE;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'id' => 'integer',
            self::RECORDED_AT => 'immutable_datetime',
            self::CONSENT_ID => 'string',
            self::VERSION => 'integer',
            self::DECISION => ConsentDecision::class,
            self::CATEGORIES => 'array',
        ];
    }
}
