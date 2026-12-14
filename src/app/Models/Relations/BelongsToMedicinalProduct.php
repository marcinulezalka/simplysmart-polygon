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

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Simplysmart\Polygon\Models\MedicinalProduct;

/**
 * Produkt leczniczy rekordu (kolumna `medicinal_product_id`).
 */
trait BelongsToMedicinalProduct
{
    /**
     * @return BelongsTo<MedicinalProduct, $this>
     */
    public function product(): BelongsTo
    {
        return $this->belongsTo(MedicinalProduct::class, MedicinalProduct::FOREIGN_KEY);
    }
}
