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

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Simplysmart\Polygon\Contracts\ZoneRegistry;
use Simplysmart\Polygon\Database\ColumnNames;
use Simplysmart\Polygon\Enums\DictionaryUpdateStatus;
use Simplysmart\Polygon\Models\Dictionaries\Country;
use Simplysmart\Polygon\Models\Dictionaries\Currency;
use Simplysmart\Polygon\Models\Dictionaries\ExchangeRate;
use Simplysmart\Polygon\Models\Dictionaries\Holiday;
use Simplysmart\Polygon\Models\Dictionaries\TaxRate;
use Simplysmart\Polygon\Models\DictionaryUpdateRequest;
use Simplysmart\Polygon\Models\Organization;
use Simplysmart\Polygon\Models\OrganizationUnitType;
use Simplysmart\Polygon\Enums\LegalDocumentType;
use Simplysmart\Polygon\Permissions\ZoneOwnerProvisioners;
use Simplysmart\Polygon\Queries\Accounts\ZoneAccounts;
use Simplysmart\Polygon\Queries\Accounts\ZoneOwners;
use Simplysmart\Polygon\Queries\Legal\LegalDocumentVersions;

/**
 * Czy zadanie konfiguracji (SetupStep) jest zrobione — według danych, nie zapisanego postępu: drugi administrator,
 * świeże kursy walut obcych (najwyżej RATES_DAYS dni), święta bieżącego roku i stawka VAT każdego włączonego kraju,
 * włączony typ jednostki, organizacja poza operatorem, właściciel w każdej strefie z rejestru właścicieli, opublikowane
 * wszystkie dokumenty prawne i brak oczekujących próśb o aktualizację słowników. Instalacja jest zrobiona zawsze
 * (panel działa dopiero po niej).
 */
final readonly class SetupProgress
{
    /** Najstarszy kurs waluty obcej (w dniach), który jeszcze zamyka zadanie kursów. */
    public const int RATES_DAYS = 7;

    public function __construct(
        private ZoneRegistry $zones,
        private ZoneAccounts $accounts,
        private ZoneOwnerProvisioners $provisioners,
        private ZoneOwners $owners,
        private LegalDocumentVersions $legal,
    ) {}

    public function done(SetupStep $step): bool
    {
        return match ($step) {
            SetupStep::Installation => true,
            SetupStep::Administrators => $this->accounts->count($this->zones->get('polygon')) > 1,
            SetupStep::ExchangeRates => $this->ratesAreFresh(),
            SetupStep::Holidays => ! $this->activeCountries()->whereNotIn(ColumnNames::ID, $this->holidayCountries())->exists(),
            SetupStep::TaxRates => ! $this->activeCountries()->whereNotIn(ColumnNames::ID, TaxRate::query()->select('country_id'))->exists(),
            SetupStep::UnitTypes => OrganizationUnitType::query()->where(ColumnNames::IS_ACTIVE, true)->exists(),
            SetupStep::Organizations => Organization::query()->whereKeyNot(Organization::HERO_ID)->exists(),
            SetupStep::Owners => $this->everyZoneHasOwner(),
            SetupStep::LegalDocuments => count($this->legal->publishedTypes()) === count(LegalDocumentType::cases()),
            SetupStep::DictionaryUpdates => ! DictionaryUpdateRequest::query()->where(ColumnNames::STATUS, DictionaryUpdateStatus::Pending->value)->exists(),
        };
    }

    private function ratesAreFresh(): bool
    {
        $foreign = Currency::query();
        $foreign->where(ColumnNames::IS_ACTIVE, true)->where(ColumnNames::IS_DEFAULT, false);
        $stale = $foreign->whereNotIn(ColumnNames::ID, ExchangeRate::query()->select('currency_id')->where('rate_date', '>=', CarbonImmutable::today()->subDays(self::RATES_DAYS)->toDateString()));

        return ! $stale->exists();
    }

    /**
     * @return Builder<Holiday>
     */
    private function holidayCountries(): Builder
    {
        $query = Holiday::query();
        $query->select('country_id')->whereYear('holiday_date', CarbonImmutable::today()->year);

        return $query;
    }

    /**
     * @return Builder<Country>
     */
    private function activeCountries(): Builder
    {
        $query = Country::query();
        $query->where(ColumnNames::IS_ACTIVE, true);

        return $query;
    }

    private function everyZoneHasOwner(): bool
    {
        foreach ($this->provisioners->zones() as $name) {
            if ($this->zones->has($name) && $this->owners->of($this->zones->get($name)) === []) {
                return false;
            }
        }

        return true;
    }
}
