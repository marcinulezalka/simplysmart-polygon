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

namespace Simplysmart\Polygon\MedicinalProducts;

use Simplysmart\Polygon\Database\ColumnNames;
use Simplysmart\Polygon\Models\MedicinalProduct;

/**
 * Produkt leczniczy ze źródła RPL z opakowaniami; toRow() daje kolumny domenowe `medicinal_products`.
 */
final readonly class MedicinalProductQuote
{
    /**
     * @param list<string> $atcCodes
     * @param list<MedicinalProductPackageQuote> $packages
     */
    public function __construct(
        public string $rplId,
        public string $name,
        public ?string $commonName = null,
        public ?string $strength = null,
        public ?string $form = null,
        public ?string $kind = null,
        public array $atcCodes = [],
        public ?string $holder = null,
        public ?string $authorisationNumber = null,
        public ?string $authorisationValidity = null,
        public ?string $procedureType = null,
        public array $packages = [],
    ) {}

    /**
     * @return array<string, string|null>
     */
    public function toRow(): array
    {
        return [
            MedicinalProduct::RPL_ID => $this->rplId,
            ColumnNames::NAME => $this->name,
            MedicinalProduct::COMMON_NAME => $this->commonName,
            MedicinalProduct::STRENGTH => $this->strength,
            MedicinalProduct::FORM => $this->form,
            MedicinalProduct::KIND => $this->kind,
            MedicinalProduct::ATC_CODES => $this->atcCodes === [] ? null : implode(', ', $this->atcCodes),
            MedicinalProduct::HOLDER => $this->holder,
            MedicinalProduct::AUTHORISATION_NUMBER => $this->authorisationNumber,
            MedicinalProduct::AUTHORISATION_VALIDITY => $this->authorisationValidity,
            MedicinalProduct::PROCEDURE_TYPE => $this->procedureType,
        ];
    }
}
