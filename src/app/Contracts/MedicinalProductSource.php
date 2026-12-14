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

namespace Simplysmart\Polygon\Contracts;

use Simplysmart\Polygon\DictionarySync\TemporaryFiles;
use Simplysmart\Polygon\MedicinalProducts\MedicinalProductQuote;
use Simplysmart\Polygon\MedicinalProducts\MedicinalProductsUnavailable;

/**
 * Źródło Rejestru Produktów Leczniczych (domyślnie MedicinalProducts\RplXmlReport; projekt może podmienić wiązanie):
 * produkty z opakowaniami, po jednym — rejestr ma dziesiątki tysięcy pozycji, więc bez wczytywania całości.
 */
interface MedicinalProductSource
{
    /**
     * @param TemporaryFiles $files Pliki tymczasowe przebiegu (np. pobrany raport), usuwane po synchronizacji.
     *
     * @return iterable<MedicinalProductQuote>
     *
     * @throws MedicinalProductsUnavailable Gdy rejestr jest niedostępny albo odpowiedź ma zły format.
     */
    public function products(TemporaryFiles $files): iterable;
}
