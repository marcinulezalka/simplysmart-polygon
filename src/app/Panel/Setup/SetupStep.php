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

namespace Simplysmart\Polygon\Panel\Setup;

use Simplysmart\Polygon\Enums\LegalDocumentType;
use Simplysmart\Polygon\Localization\PackageText;
use Simplysmart\Polygon\Panel\DictionaryTab;
use Simplysmart\Polygon\Zones\PolygonPermission;

/**
 * Zadanie listy konfiguracji systemu na pulpicie panelu (Panel\Setup\SetupChecklist) w kolejności wykonywania: sekcja,
 * w której się je wykonuje, uprawnienie do jej otwarcia i ikona. Czy zadanie jest zrobione, wynika z danych
 * (Panel\Setup\SetupProgress), więc lista nie przechowuje postępu.
 */
enum SetupStep: string
{
    case Installation = 'installation';
    case Administrators = 'administrators';
    case ExchangeRates = 'exchange_rates';
    case Holidays = 'holidays';
    case TaxRates = 'tax_rates';
    case UnitTypes = 'unit_types';
    case Organizations = 'organizations';
    case Owners = 'owners';
    case LegalDocuments = 'legal_documents';
    case DictionaryUpdates = 'dictionary_updates';

    /**
     * Uprawnienie do sekcji zadania (bez niego zadanie nie pojawia się na liście); null — każde konto panelu.
     */
    public function permission(): ?PolygonPermission
    {
        return match ($this) {
            self::Installation => null,
            self::Administrators => PolygonPermission::AccountsView,
            self::ExchangeRates, self::Holidays, self::TaxRates, self::DictionaryUpdates => PolygonPermission::DictionariesView,
            self::UnitTypes, self::LegalDocuments => PolygonPermission::SettingsView,
            self::Organizations => PolygonPermission::OrganizationsView,
            self::Owners => PolygonPermission::OwnersView,
        };
    }

    /**
     * Krótka nazwa trasy sekcji i jej parametry.
     *
     * @return array{0: string, 1: array<string, string>}
     */
    public function route(): array
    {
        return match ($this) {
            self::Installation => ['dashboard', []],
            self::Administrators => ['administrators.index', []],
            self::ExchangeRates => ['dictionaries.index', ['tab' => DictionaryTab::ExchangeRates->value]],
            self::Holidays => ['dictionaries.index', ['tab' => DictionaryTab::Holidays->value]],
            self::TaxRates => ['dictionaries.index', ['tab' => DictionaryTab::TaxRates->value]],
            self::UnitTypes => ['unit-types.index', []],
            self::Organizations => ['organizations.index', []],
            self::Owners => ['owners.index', []],
            self::LegalDocuments => ['legal-documents.index', ['document' => LegalDocumentType::Cookies->value]],
            self::DictionaryUpdates => ['dictionary-updates.index', []],
        };
    }

    public function icon(): string
    {
        return match ($this) {
            self::Installation => 'cpu',
            self::Administrators => 'people',
            self::ExchangeRates, self::TaxRates => 'invoice',
            self::Holidays => 'history',
            self::UnitTypes => 'grid',
            self::Organizations => 'organizations',
            self::Owners => 'shield',
            self::LegalDocuments => 'document',
            self::DictionaryUpdates => 'inbox',
        };
    }

    public function title(): string
    {
        return PackageText::get('panel.setup.steps.' . $this->value . '.title');
    }

    public function lead(): string
    {
        return PackageText::get('panel.setup.steps.' . $this->value . '.lead');
    }
}
