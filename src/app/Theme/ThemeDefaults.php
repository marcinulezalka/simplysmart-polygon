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

namespace Simplysmart\Polygon\Theme;

use Simplysmart\Polygon\Enums\ColorTheme;
use Simplysmart\Polygon\Models\Organization;

/**
 * Domyślny motyw instalacji i widoczność przełącznika palety (`json_default_settings.theme` organizacji hero,
 * Organization::HERO_ID; sekcja `theme` pliku instalacji, Install\ThemeInstaller): bez organizacji hero albo bez
 * ustawienia — ColorTheme::Auto i przełącznik widoczny (zachowanie sprzed tego ustawienia). View\ColorThemePreference
 * wraca do default() tylko gdy nie ma ciasteczka ani wyglądu konta; header.blade.php chowa całe okno „Dostępność”,
 * gdy showSwitcher() jest false.
 */
final class ThemeDefaults
{
    public const string SETTING = 'theme';

    public const string DEFAULT = 'default';

    public const string SHOW_SWITCHER = 'show_switcher';

    /** @var array<array-key, mixed>|null */
    private ?array $settings = null;

    public function default(): ColorTheme
    {
        $value = $this->settings()[self::DEFAULT] ?? null;

        return is_string($value) ? (ColorTheme::tryFrom($value) ?? ColorTheme::Auto) : ColorTheme::Auto;
    }

    public function showSwitcher(): bool
    {
        $value = $this->settings()[self::SHOW_SWITCHER] ?? null;

        return is_bool($value) ? $value : true;
    }

    /**
     * @return array<array-key, mixed>
     */
    private function settings(): array
    {
        if ($this->settings === null) {
            $settings = Organization::query()->find(Organization::HERO_ID)?->defaultSetting(self::SETTING);
            $this->settings = is_array($settings) ? $settings : [];
        }

        return $this->settings;
    }
}
