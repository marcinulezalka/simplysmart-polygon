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

use Simplysmart\Polygon\Enums\ColorTheme;
use Simplysmart\Polygon\Enums\FontSize;
use Simplysmart\Polygon\Models\ZoneAccount;

/**
 * Wygląd zapisany na koncie (`json_default_settings.appearance`: tryb kolorów i rozmiar tekstu): po zalogowaniu ma pierwszeństwo
 * przed ciasteczkami przeglądarki (View\ColorThemePreference, View\FontSizePreference), więc konto widzi swój wygląd na każdym
 * urządzeniu. Brak wyboru — ciasteczko albo wartość domyślna.
 */
final readonly class AccountAppearance
{
    public const string SETTING = 'appearance';

    public const string THEME = 'theme';

    public const string FONT_SIZE = 'font_size';

    public function theme(ZoneAccount $account): ?ColorTheme
    {
        $value = $this->chosen($account)[self::THEME] ?? null;

        return is_string($value) ? ColorTheme::tryFrom($value) : null;
    }

    public function fontSize(ZoneAccount $account): ?FontSize
    {
        $value = $this->chosen($account)[self::FONT_SIZE] ?? null;

        return is_string($value) ? FontSize::tryFrom($value) : null;
    }

    /**
     * Zapisuje podane ustawienia (pominięte zostają bez zmian).
     */
    public function save(ZoneAccount $account, ?ColorTheme $theme, ?FontSize $fontSize): void
    {
        $chosen = [...$this->chosen($account), ...array_filter([self::THEME => $theme?->value, self::FONT_SIZE => $fontSize?->value], is_string(...))];

        $account->putDefaultSettings([self::SETTING => $chosen === [] ? null : $chosen]);
    }

    /**
     * Usuwa wygląd konta: wraca ciasteczko przeglądarki albo wartość domyślna.
     */
    public function reset(ZoneAccount $account): void
    {
        $account->putDefaultSettings([self::SETTING => null]);
    }

    /**
     * @return array<array-key, mixed>
     */
    private function chosen(ZoneAccount $account): array
    {
        $chosen = $account->defaultSetting(self::SETTING);

        return is_array($chosen) ? $chosen : [];
    }
}
