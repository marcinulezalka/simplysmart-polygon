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

namespace Simplysmart\Polygon\Enums;

use Simplysmart\Polygon\Localization\PackageText;

/**
 * Dziedzina naruszenia w zgłoszeniu sygnalisty (`whistleblower_reports.category`) — obszary z art. 3 ust. 1 ustawy
 * o ochronie sygnalistów, regulacje wewnętrzne organizacji i inne. Teksty: `enums.whistleblowing_category.<value>`.
 */
enum WhistleblowingCategory: string
{
    case Corruption = 'corruption';
    case PublicProcurement = 'public_procurement';
    case FinancialServices = 'financial_services';
    case MoneyLaundering = 'money_laundering';
    case ProductSafety = 'product_safety';
    case TransportSafety = 'transport_safety';
    case Environment = 'environment';
    case NuclearSafety = 'nuclear_safety';
    case FoodSafety = 'food_safety';
    case AnimalHealth = 'animal_health';
    case PublicHealth = 'public_health';
    case ConsumerProtection = 'consumer_protection';
    case Privacy = 'privacy';
    case NetworkSecurity = 'network_security';
    case PublicFinances = 'public_finances';
    case InternalMarket = 'internal_market';
    case HumanRights = 'human_rights';
    case InternalRules = 'internal_rules';
    case Other = 'other';

    public function label(): string
    {
        return PackageText::get('enums.whistleblowing_category.' . $this->value);
    }
}
