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

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Zapis na powiadomienie o starcie Polygon (strona prelaunch).
 *
 * @property int $id
 * @property string $email
 * @property array<int, string> $apps
 * @property string|null $locale
 */
class PrelaunchSignup extends Model
{
    /** Klucze modułów z checkboxów formularza (pole apps[]). */
    public const APPS = [
        'simplyQ',
        'smartBoard',
        'simplyTry',
        'elearning',
        'service',
        'planner',
    ];

    protected $fillable = [
        'email',
        'apps',
        'locale',
    ];

    protected function casts(): array
    {
        return [
            'apps' => 'array',
        ];
    }
}
