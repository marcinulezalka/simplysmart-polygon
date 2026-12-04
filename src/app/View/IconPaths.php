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

namespace Simplysmart\Polygon\View;

/**
 * Ikony konturowe 24 × 24 (ścieżki SVG z obrysem 2 px) dla `<x-polygon::icon>` — nawigacja i akcje panelu. Nieznana
 * nazwa daje pustą ikonę, więc widok się nie wywraca.
 */
final class IconPaths
{
    /** @var array<string, string> */
    public const array PATHS = [
        'dashboard' => 'M4 4h7v7H4zM13 4h7v4h-7zM13 10h7v10h-7zM4 13h7v7H4z',
        'zones' => 'M12 3 3 8l9 5 9-5zM3 12.5l9 5 9-5M3 17l9 5 9-5',
        'organizations' => 'M4 21V5l8-2v18M12 21V9l8 2v10M3 21h18M7 8h2M7 12h2M7 16h2M15 14h2M15 18h2',
        'people' => 'M9 11a3.5 3.5 0 1 0 0-7 3.5 3.5 0 0 0 0 7zM2.5 20c.8-3.4 3.4-5.5 6.5-5.5s5.7 2.1 6.5 5.5M16 4.3a3.5 3.5 0 0 1 0 6.4M18.5 14.8c1.6.8 2.7 2.6 3 5.2',
        'history' => 'M3 12a9 9 0 1 0 3-6.7M3 4v4h4M12 7v5l3 2',
        'globe' => 'M12 21a9 9 0 1 0 0-18 9 9 0 0 0 0 18zM3 12h18M12 3c2.5 2.5 3.5 5.5 3.5 9s-1 6.5-3.5 9c-2.5-2.5-3.5-5.5-3.5-9s1-6.5 3.5-9z',
        'inbox' => 'M4 13l2-8h12l2 8v6H4zM4 13h5l1 2h4l1-2h5',
        'document' => 'M7 3h7l5 5v13H7zM14 3v5h5M10 13h6M10 17h6',
        'book' => 'M5 4.5A1.5 1.5 0 0 1 6.5 3H19v15H6.5A1.5 1.5 0 0 0 5 19.5zM5 19.5A1.5 1.5 0 0 0 6.5 21H19',
        'menu' => 'M4 6h16M4 12h16M4 18h16',
        'shield' => 'M12 3l7 3v6c0 4.5-3 7.5-7 9-4-1.5-7-4.5-7-9V6z',
        'logout' => 'M15 4h4v16h-4M10 8l-4 4 4 4M6 12h10',
        'chevron-right' => 'M9 6l6 6-6 6',
    ];

    public static function for(string $name): string
    {
        return self::PATHS[$name] ?? '';
    }
}
