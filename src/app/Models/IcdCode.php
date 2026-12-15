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

use Simplysmart\Polygon\Database\ColumnNames;

/**
 * Kod klasyfikacji chorób (`icd_codes`): system (`system`, np. `icd10`), kod, nazwa i kod nadrzędny. Słownik
 * wypełnia synchronizacja z Centrum e-Zdrowia (Icd\IcdUpdater) i import pliku CSV w panelu (Icd\IcdImporter,
 * komenda `polygon:icd:import`); kod wycofany (`is_active = false`) zostaje w słowniku, ale nie jest podpowiadany.
 * Zapis tylko przez Icd\IcdImporter (docs/baza-danych.md §26).
 *
 * @property string $system
 * @property string $code
 * @property string|null $parent_code
 * @property string|null $last_sync_token
 */
final class IcdCode extends DataModel
{
    public const string TABLE = 'icd_codes';

    public const string ICD10 = 'icd10';

    public const string SYSTEM = 'system';

    public const string CODE = 'code';

    public const string PARENT_CODE = 'parent_code';

    protected $table = self::TABLE;

    /**
     * @var array<string, mixed>
     */
    protected $attributes = ['is_active' => true];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [self::SYSTEM => 'string', self::CODE => 'string', self::PARENT_CODE => 'string', ColumnNames::LAST_SYNC_TOKEN => 'string'];
    }
}
