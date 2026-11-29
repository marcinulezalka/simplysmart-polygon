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

namespace Simplysmart\Polygon\Prelaunch;

/**
 * Aplikacja, na którą można zgłosić zainteresowanie w formularzu zapisu strony startowej Polygon (lang `prelaunch.apps.*`,
 * ikona z lokalnej kolekcji `resources/icons/lucide.json`). Jedno źródło prawdy dla checkboxów formularza
 * (Http\Controllers\Prelaunch\ShowPrelaunchController) i walidacji zgłoszenia (Http\Controllers\Prelaunch\SignUpForPrelaunchController).
 */
enum PrelaunchApp: string
{
    case SimplyQ = 'simplyQ';
    case SmartBoard = 'smartBoard';
    case SimplyTry = 'simplyTry';
    case Elearning = 'elearning';
    case Service = 'service';
    case Planner = 'planner';

    public function label(): string
    {
        return text('prelaunch.apps.' . $this->value . '.name');
    }

    public function description(): string
    {
        return text('prelaunch.apps.' . $this->value . '.description');
    }

    /** Nazwa ikony w resources/icons/lucide.json. */
    public function icon(): string
    {
        return match ($this) {
            self::SimplyQ => 'shield-check',
            self::SmartBoard => 'key',
            self::SimplyTry => 'terminal',
            self::Elearning => 'graduation-cap',
            self::Service => 'wrench',
            self::Planner => 'calendar',
        };
    }
}
