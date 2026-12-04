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

namespace Simplysmart\Polygon\Organizations;

use Illuminate\Validation\Rule;
use Simplysmart\Polygon\Database\ColumnNames;
use Simplysmart\Polygon\Identifiers\Nip as NipNumber;
use Simplysmart\Polygon\Models\Dictionaries\Country;
use Simplysmart\Polygon\Models\Organization;
use Simplysmart\Polygon\Rules\Nip;

/**
 * Walidacja formularza danych organizacji (panel): nazwa, nazwa skrócona, NIP z sumą kontrolną, REGON (9 albo 14 cyfr),
 * KRS (10 cyfr), kod pocztowy 00-000, adresy e-mail, kraj spośród aktywnych krajów słownika, telefony (cyfry, spacje,
 * `+`, nawiasy i myślniki), kolor `#RRGGBB` i długości kolumn z Organization::DETAIL_LENGTHS. Puste pola to brak wartości.
 */
final readonly class OrganizationForm
{
    private const int NAME_MAX_LENGTH = 255;

    /**
     * Dane z wyniku walidacji z rules() (kontroler może dołożyć własne pola do tej samej walidacji).
     *
     * @param array<array-key, mixed> $validated
     */
    public function data(array $validated): OrganizationData
    {
        $details = [];

        foreach (array_keys(Organization::DETAIL_LENGTHS) as $column) {
            $value = self::filled($validated[$column] ?? null);

            if ($value !== null) {
                $details[$column] = match ($column) {
                    Organization::NIP => NipNumber::normalise($value),
                    Organization::COLOR => strtolower($value),
                    Organization::COUNTRY_CODE => strtoupper($value),
                    default => $value,
                };
            }
        }

        return new OrganizationData(self::filled($validated['name'] ?? null) ?? '', self::filled($validated[Organization::SHORT_NAME] ?? null), $details);
    }

    /**
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        $rules = [
            'name' => ['required', 'string', 'max:' . self::NAME_MAX_LENGTH],
            Organization::SHORT_NAME => ['nullable', 'string', 'max:' . Organization::SHORT_NAME_MAX_LENGTH],
        ];

        foreach (Organization::DETAIL_LENGTHS as $column => $length) {
            $rules[$column] = ['nullable', 'string', ...match ($column) {
                Organization::NIP => ['max:20', new Nip()],
                Organization::REGON => ['regex:/^(\d{9}|\d{14})$/'],
                Organization::KRS => ['regex:/^\d{10}$/'],
                Organization::POSTAL_CODE => ['regex:/^\d{2}-\d{3}$/'],
                Organization::EMAIL, Organization::BILLING_EMAIL => ['email:rfc', 'max:' . $length],
                Organization::PHONE, Organization::MOBILE_PHONE => ['regex:/^\+?[0-9][0-9 ()-]*$/', 'max:' . $length],
                Organization::COUNTRY_CODE => [Rule::in($this->countryCodes())],
                Organization::COLOR => ['regex:/^#[0-9a-fA-F]{6}$/'],
                default => ['max:' . $length],
            }];
        }

        return $rules;
    }

    /**
     * @return list<string>
     */
    private function countryCodes(): array
    {
        $query = Country::query();
        $query->where(ColumnNames::IS_ACTIVE, true);

        return array_values(array_filter($query->pluck(Country::codeColumn())->all(), is_string(...)));
    }

    private static function filled(mixed $value): ?string
    {
        return is_string($value) && trim($value) !== '' ? trim($value) : null;
    }
}
