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

namespace Simplysmart\Polygon\Install;

use Simplysmart\Polygon\Models\Organization;
use Simplysmart\Polygon\Theme\ThemeDefaults;

/**
 * Zapisuje domyślny motyw instalacji (sekcja `theme` pliku instalacji, już połączone przez Installer — ostatni plik z
 * sekcją wygrywa) na organizacji hero (`json_default_settings.theme`, Theme\ThemeDefaults): bez sekcji `theme` w
 * żadnym pliku nic się nie zmienia. Działa w transakcji instalatora (Installer), po OrganizationInstaller — organizacja
 * hero już istnieje (założona wcześniej, poza plikami instalacji — polygon:organizations:seed).
 */
final readonly class ThemeInstaller
{
    public function install(?InstallTheme $theme, InstallReport $report): void
    {
        if ($theme === null) {
            return;
        }

        $hero = Organization::query()->find(Organization::HERO_ID);

        if ($hero === null) {
            throw InvalidInstallFile::merged('the hero organization does not exist (run php artisan polygon:organizations:seed).');
        }

        $hero->putDefaultSettings([
            ThemeDefaults::SETTING => [
                ThemeDefaults::DEFAULT => $theme->default->value,
                ThemeDefaults::SHOW_SWITCHER => $theme->showSwitcher,
            ],
        ]);

        $report->theme = sprintf(
            'Motyw domyślny: %s (przełącznik palety %s).',
            $theme->default->value,
            $theme->showSwitcher ? 'widoczny' : 'ukryty',
        );
    }
}
