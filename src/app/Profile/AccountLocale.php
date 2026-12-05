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

namespace Simplysmart\Polygon\Profile;

use Locale;
use Simplysmart\Polygon\Contracts\InterfaceLocales;
use Simplysmart\Polygon\Models\ZoneAccount;

/**
 * Język interfejsu wybrany przez konto (`json_default_settings.locale`): tylko język włączony (Contracts\InterfaceLocales),
 * wybór na profilu, gdy włączonych jest kilka. Bez wyboru — domyślny język aplikacji. Stosuje go middleware
 * Http\Middleware\ApplyAccountLocale.
 */
final readonly class AccountLocale
{
    public const string SETTING = 'locale';

    public function __construct(
        private InterfaceLocales $locales,
    ) {}

    public function of(ZoneAccount $account): ?string
    {
        $locale = $account->defaultSetting(self::SETTING);

        return is_string($locale) && $this->locales->isEnabled($locale) ? $locale : null;
    }

    /**
     * Czy konto może wybrać język (włączony więcej niż jeden).
     */
    public function isSelectable(): bool
    {
        return count($this->locales->enabled()) > 1;
    }

    /**
     * Nazwa domyślnego języka aplikacji (pozycja „Domyślny” na profilu).
     */
    public function defaultName(): string
    {
        $default = $this->locales->default();

        return $this->choices()[$default] ?? $default;
    }

    /**
     * Języki do wyboru: kod → nazwa w tym języku (np. `en` → „English”).
     *
     * @return array<string, string>
     */
    public function choices(): array
    {
        $choices = [];

        foreach ($this->locales->enabled() as $locale) {
            $name = Locale::getDisplayLanguage($locale, $locale);
            $choices[$locale] = ! is_string($name) ? $locale : mb_strtoupper(mb_substr($name, 0, 1)) . mb_substr($name, 1);
        }

        return $choices;
    }
}
