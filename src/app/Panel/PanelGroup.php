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

namespace Simplysmart\Polygon\Panel;

use Simplysmart\Polygon\Contracts\HasLabel;
use Simplysmart\Polygon\Localization\PackageText;

/**
 * Grupa nawigacji panelu strefy `polygon` (nagłówek w szufladzie nawigacji), w kolejności przypadków.
 */
enum PanelGroup: string implements HasLabel
{
    case Overview = 'overview';
    case Management = 'management';
    case Settings = 'settings';
    case Help = 'help';

    public function label(): string
    {
        return PackageText::get('panel.groups.' . $this->value);
    }
}
