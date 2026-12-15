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
        'check' => 'M5 12.5l4.5 4.5L19 7.5',
        'close' => 'M6 6l12 12M18 6 6 18',
        'add' => 'M12 5v14M5 12h14',
        'edit' => 'M4 20h4L19 9l-4-4L4 16zM13.5 6.5l4 4',
        'block' => 'M12 3a9 9 0 1 0 0 18 9 9 0 0 0 0-18zM5.6 5.6l12.8 12.8',
        'alert' => 'M12 3 2 20h20zM12 10v4M12 17h.01',
        'save' => 'M5 3h11l3 3v15H5zM8 3v5h7V3M8 21v-7h8v7',
        'publish' => 'M12 16V4M7 9l5-5 5 5M5 20h14',
        'upload' => 'M12 15V4M8 8l4-4 4 4M4 15v5h16v-5',
        'download' => 'M12 4v11M8 11l4 4 4-4M4 15v5h16v-5',
        'delete' => 'M4 7h16M10 11v6M14 11v6M6 7l1 13h10l1-13M9 7V4h6v3',
        'user' => 'M12 12a4 4 0 1 0 0-8 4 4 0 0 0 0 8zM4.5 20.5c1-3.8 4-6 7.5-6s6.5 2.2 7.5 6',
        'cookie' => 'M12 3a9 9 0 1 0 9 9 4 4 0 0 1-4-4 4 4 0 0 1-5-5zM8.5 11.5h.01M12 16h.01M15.5 14h.01',
        'lock' => 'M6 11h12v10H6zM8.5 11V8a3.5 3.5 0 0 1 7 0v3',
        'search' => 'M10.5 4a6.5 6.5 0 1 0 0 13 6.5 6.5 0 0 0 0-13zM15.5 15.5L20 20',
        'tasks' => 'M10 6h10M10 12h10M10 18h10M4 6l1.5 1.5L8 5M4 12l1.5 1.5L8 11M4.5 18h.01',
        'shield-check' => 'M12 3l7 3v6c0 4.5-3 7.5-7 9-4-1.5-7-4.5-7-9V6zM9 12l2 2 4-4',
        'bold' => 'M7 4h6a4 4 0 0 1 0 8H7zM7 12h7a4 4 0 0 1 0 8H7z',
        'italic' => 'M10 4h8M6 20h8M14 4l-4 16',
        'list-bulleted' => 'M9 6h11M9 12h11M9 18h11M4.5 6h.01M4.5 12h.01M4.5 18h.01',
        'list-numbered' => 'M10 6h10M10 12h10M10 18h10M4 4h1v5M4 9h2M4 14.5a1.5 1.5 0 0 1 3 0c0 1.5-3 2.5-3 4.5h3',
        'quote' => 'M5 11h4v6H5zM5 11c0-3 1.5-5 4-6M14 11h4v6h-4zM14 11c0-3 1.5-5 4-6',
        'link' => 'M10 14a4 4 0 0 0 5.7 0l3-3a4 4 0 0 0-5.7-5.7l-1 1M14 10a4 4 0 0 0-5.7 0l-3 3a4 4 0 0 0 5.7 5.7l1-1',
        'link-off' => 'M10 14a4 4 0 0 0 5.7 0l1-1M14 10a4 4 0 0 0-5.7 0l-3 3a4 4 0 0 0 5.7 5.7M13 5.3l.3-.3a4 4 0 0 1 5.7 5.7l-.3.3M3 3l18 18',
        'undo' => 'M9 14 4 9l5-5M4 9h10a6 6 0 0 1 0 12h-3',
        'redo' => 'M15 14l5-5-5-5M20 9H10a6 6 0 0 0 0 12h3',
        // Ikony listy zadań (panel/tasks): menu działań, termin, stany i commity.
        'more-vert' => 'M13 5a1 1 0 1 1-2 0 1 1 0 0 1 2 0zM13 12a1 1 0 1 1-2 0 1 1 0 0 1 2 0zM13 19a1 1 0 1 1-2 0 1 1 0 0 1 2 0z',
        'calendar' => 'M8 3v4M16 3v4M3 10h18M5 5h14a2 2 0 0 1 2 2v12a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V7a2 2 0 0 1 2-2z',
        'play' => 'M7 4.5v15l12-7.5z',
        'pause' => 'M8 5v14M16 5v14',
        'send' => 'M21 3 10 14M21 3l-7 18-4-7-7-4z',
        'commit' => 'M12 9a3 3 0 1 0 0 6 3 3 0 0 0 0-6zM3 12h6M15 12h6',
        'chevron-down' => 'M6 9l6 6 6-6',
        // Ikony organizacji i typów jednostek (Models\Organization::ICONS).
        'building' => 'M5 21V4h10v17M15 9h4v12M3 21h18M8 8h2M8 12h2M8 16h2',
        'users' => 'M9 11a3.5 3.5 0 1 0 0-7 3.5 3.5 0 0 0 0 7zM2.5 20c.8-3.4 3.4-5.5 6.5-5.5s5.7 2.1 6.5 5.5M16 4.3a3.5 3.5 0 0 1 0 6.4M18.5 14.8c1.6.8 2.7 2.6 3 5.2',
        'cross' => 'M9 3h6v6h6v6h-6v6H9v-6H3V9h6z',
        'heart' => 'M12 20s-7-4.4-9-9a4.5 4.5 0 0 1 9-3 4.5 4.5 0 0 1 9 3c-2 4.6-9 9-9 9z',
        'activity' => 'M3 12h4l3-8 4 16 3-8h4',
        'invoice' => 'M6 3h12v18l-3-2-3 2-3-2-3 2zM9 8h6M9 12h6M9 16h3',
        'settings' => 'M12 15a3 3 0 1 0 0-6 3 3 0 0 0 0 6zM12 2v3M12 19v3M4.9 4.9 7 7M17 17l2.1 2.1M2 12h3M19 12h3M4.9 19.1 7 17M17 7l2.1-2.1',
        'clipboard' => 'M8 3h8v4H8zM8 5H5v16h14V5h-3M9 12h6M9 16h6',
        'cpu' => 'M7 7h10v10H7zM10 10h4v4h-4zM9 3v4M15 3v4M9 17v4M15 17v4M3 9h4M3 15h4M17 9h4M17 15h4',
        'book-open' => 'M3 5h6a3 3 0 0 1 3 3v12a2 2 0 0 0-2-2H3zM21 5h-6a3 3 0 0 0-3 3v12a2 2 0 0 1 2-2h7z',
        'home' => 'M3 11l9-8 9 8M5 9.5V21h5v-6h4v6h5V9.5',
        'grid' => 'M4 4h6v6H4zM14 4h6v6h-6zM4 14h6v6H4zM14 14h6v6h-6z',
    ];

    public static function for(string $name): string
    {
        return self::PATHS[$name] ?? '';
    }
}
