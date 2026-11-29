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

namespace Simplysmart\Polygon\Consent;

/**
 * Kategoria zgody na pliki cookies (pasek zgody i okno „Ustawienia cookies”, resources/js/cookie-consent.js). Każda
 * kategoria niesie sygnały Google Consent Mode v2 (`consentSignals()`), które skrypt przekazuje do `dataLayer` — narzędzie
 * analityczne albo reklamowe dodane do strony dostaje stan zgody bez własnej obsługi paska.
 */
enum ConsentCategory: string
{
    case Necessary = 'necessary';
    case Analytics = 'analytics';
    case Marketing = 'marketing';

    /** Kategoria zawsze włączona — bez niej strona nie działa, więc nie wymaga zgody (art. 173 ust. 3 Prawa telekomunikacyjnego). */
    public function isRequired(): bool
    {
        return $this === self::Necessary;
    }

    public function label(): string
    {
        return text('prelaunch.consent.categories.' . $this->value . '.label');
    }

    public function description(): string
    {
        return text('prelaunch.consent.categories.' . $this->value . '.description');
    }

    /** Nazwa ikony w resources/icons/lucide.json. */
    public function icon(): string
    {
        return match ($this) {
            self::Necessary => 'lock',
            self::Analytics => 'chart-column',
            self::Marketing => 'megaphone',
        };
    }

    /**
     * Sygnały Google Consent Mode v2 ustawiane zgodą na tę kategorię.
     *
     * @return list<string>
     */
    public function consentSignals(): array
    {
        return match ($this) {
            self::Necessary => ['functionality_storage', 'security_storage'],
            self::Analytics => ['analytics_storage'],
            self::Marketing => ['ad_storage', 'ad_user_data', 'ad_personalization'],
        };
    }

    /**
     * Konfiguracja kategorii dla skryptu zgody (`data-pg-consent-categories`): klucz kategorii → czy wymagana i jej sygnały.
     *
     * @return array<string, array{required: bool, signals: list<string>}>
     */
    public static function scriptConfig(): array
    {
        $config = [];

        foreach (self::cases() as $category) {
            $config[$category->value] = ['required' => $category->isRequired(), 'signals' => $category->consentSignals()];
        }

        return $config;
    }
}
