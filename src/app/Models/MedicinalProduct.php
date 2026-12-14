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
use Simplysmart\Polygon\Models\Relations\HasMedicinalProductPackages;

/**
 * Produkt leczniczy z Rejestru Produktów Leczniczych (`medicinal_products`, docs/baza-danych.md §26): identyfikator
 * w rejestrze (`rpl_id`), nazwa handlowa (`name`), nazwa powszechnie stosowana, moc, postać, rodzaj preparatu, kody ATC,
 * podmiot odpowiedzialny, numer i ważność pozwolenia, typ procedury. Produkt, którego rejestr już nie podaje, jest
 * wycofany (`is_active = false`), nigdy usunięty. Zapis tylko przez MedicinalProducts\MedicinalProductsUpdater.
 *
 * @property string $rpl_id
 * @property string|null $common_name
 * @property string|null $strength
 * @property string|null $form
 * @property string|null $kind
 * @property string|null $atc_codes
 * @property string|null $marketing_authorisation_holder
 * @property string|null $authorisation_number
 * @property string|null $authorisation_validity
 * @property string|null $procedure_type
 * @property string|null $last_sync_token
 */
final class MedicinalProduct extends DataModel
{
    use HasMedicinalProductPackages;

    public const string TABLE = 'medicinal_products';

    public const string FOREIGN_KEY = 'medicinal_product_id';

    public const string RPL_ID = 'rpl_id';

    public const string COMMON_NAME = 'common_name';

    public const string STRENGTH = 'strength';

    public const string FORM = 'form';

    public const string KIND = 'kind';

    public const string ATC_CODES = 'atc_codes';

    public const string HOLDER = 'marketing_authorisation_holder';

    public const string AUTHORISATION_NUMBER = 'authorisation_number';

    public const string AUTHORISATION_VALIDITY = 'authorisation_validity';

    public const string PROCEDURE_TYPE = 'procedure_type';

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
            self::RPL_ID => 'string',
            self::COMMON_NAME => 'string',
            self::STRENGTH => 'string',
            self::FORM => 'string',
            self::KIND => 'string',
            self::ATC_CODES => 'string',
            self::HOLDER => 'string',
            self::AUTHORISATION_NUMBER => 'string',
            self::AUTHORISATION_VALIDITY => 'string',
            self::PROCEDURE_TYPE => 'string',
            ColumnNames::LAST_SYNC_TOKEN => 'string',
        ];
    }
}
