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

namespace Simplysmart\Polygon\Models\Relations;

use Illuminate\Database\Eloquent\Relations\HasMany;
use Simplysmart\Polygon\Models\MedicinalProduct;
use Simplysmart\Polygon\Models\MedicinalProductPackage;

/**
 * Opakowania produktu leczniczego (`medicinal_product_packages.medicinal_product_id`).
 */
trait HasMedicinalProductPackages
{
    /**
     * @return HasMany<MedicinalProductPackage, $this>
     */
    public function packages(): HasMany
    {
        return $this->hasMany(MedicinalProductPackage::class, MedicinalProduct::FOREIGN_KEY);
    }
}
