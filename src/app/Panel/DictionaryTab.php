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

namespace Simplysmart\Polygon\Panel;

use Simplysmart\Polygon\Contracts\HasLabel;
use Simplysmart\Polygon\Localization\Dictionary;
use Simplysmart\Polygon\Localization\PackageText;

/**
 * Zakładka sekcji „Słowniki” panelu (wartość = segment adresu): kraje, języki i waluty (włączanie wpisów), kursy walut,
 * święta, stawki VAT, jednostki miar (podgląd jednostek kraju), tłumaczenia (pobranie i przesłanie plików JSON),
 * Rejestr Produktów Leczniczych i ICD-10 (synchronizacja ze źródła zewnętrznego).
 */
enum DictionaryTab: string implements HasLabel
{
    case Countries = 'countries';
    case Languages = 'languages';
    case Currencies = 'currencies';
    case ExchangeRates = 'exchange-rates';
    case Holidays = 'holidays';
    case TaxRates = 'tax-rates';
    case MeasureUnits = 'measure-units';
    case Translations = 'translations';
    case MedicinalProducts = 'medicinal-products';
    case Icd = 'icd';

    /** Przedrostek krótkich nazw tras słowników panelu. */
    public const string ROUTE_PREFIX = 'dictionaries.';

    /**
     * Słownik wpisów włączanych przez administratora; null — zakładka innego rodzaju.
     */
    public function dictionary(): ?Dictionary
    {
        return Dictionary::tryFrom($this->value);
    }

    /**
     * Krótka nazwa trasy zakładki (`dictionaries.<zakładka>`, kontroler w Http\Controllers\Panel\Dictionaries).
     */
    public function routeName(): string
    {
        return self::ROUTE_PREFIX . $this->value;
    }

    public function label(): string
    {
        return PackageText::get('panel.dictionaries.tabs.' . $this->value);
    }
}
