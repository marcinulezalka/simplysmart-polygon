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
use Simplysmart\Polygon\Models\Relations\BelongsToMedicinalProduct;

/**
 * Opakowanie produktu leczniczego z RPL (`medicinal_product_packages`, docs/baza-danych.md §26): identyfikator
 * opakowania w rejestrze (`source_id`, unikalny w produkcie), kod GTIN (pusty w rejestrze — `null`; bez UNIQUE, bo
 * rejestr go nie gwarantuje), opis jednostek (`name`), kategoria dostępności. Opakowanie skasowane albo nieobecne
 * w rejestrze jest wycofane (`is_active = false`), nigdy usunięte.
 *
 * @property int $medicinal_product_id
 * @property string $source_id
 * @property string|null $gtin
 * @property string|null $availability_category
 * @property string|null $last_sync_token
 */
final class MedicinalProductPackage extends DataModel
{
    use BelongsToMedicinalProduct;

    public const string TABLE = 'medicinal_product_packages';

    public const string SOURCE_ID = 'source_id';

    public const string GTIN = 'gtin';

    public const string AVAILABILITY_CATEGORY = 'availability_category';

    protected $table = self::TABLE;

    public function usesRecordStatus(): bool
    {
        return false;
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            MedicinalProduct::FOREIGN_KEY => 'integer',
            self::SOURCE_ID => 'string',
            self::GTIN => 'string',
            self::AVAILABILITY_CATEGORY => 'string',
            ColumnNames::LAST_SYNC_TOKEN => 'string',
        ];
    }
}
