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

use Simplysmart\Polygon\Documentation\DocumentationSystem;
use Simplysmart\Polygon\Http\DocumentationRoutes;
use Simplysmart\Polygon\Localization\PackageText;
use Simplysmart\Polygon\Navigation\NavigationItem;

/**
 * Sekcje panelu zarządzania strefy `polygon` (docs/panel.md): trasa, ikona i grupa każdej sekcji. Sekcji, której trasa
 * jeszcze nie istnieje albo której konto nie może otworzyć, nawigacja nie pokazuje (Navigation\ZoneNavigation),
 * więc kolejne ekrany wystarczy dodać w `routes/zone.php`.
 */
final class PanelNavigation
{
    public const string DASHBOARD = 'dashboard';

    /**
     * Trasa, ikona i grupa sekcji w kolejności nawigacji.
     *
     * @var array<string, array{string, string, PanelGroup}>
     */
    private const array SECTIONS = [
        'dashboard' => [self::DASHBOARD, 'dashboard', PanelGroup::Overview],
        'tasks' => ['tasks.index', 'tasks', PanelGroup::Overview],
        'zones' => ['zones.index', 'zones', PanelGroup::Management],
        'organizations' => ['organizations.index', 'organizations', PanelGroup::Management],
        'owners' => ['owners.index', 'shield', PanelGroup::Management],
        'administrators' => ['administrators.index', 'people', PanelGroup::Management],
        'audit' => ['audit.index', 'history', PanelGroup::Management],
        'whistleblowing' => ['whistleblowing.index', 'shield-check', PanelGroup::Management],
        'dictionaries' => ['dictionaries.index', 'globe', PanelGroup::Settings],
        'unit_types' => ['unit-types.index', 'grid', PanelGroup::Settings],
        'dictionary_updates' => ['dictionary-updates.index', 'inbox', PanelGroup::Settings],
        'legal_documents' => ['legal-documents.index', 'document', PanelGroup::Settings],
        'consents' => ['consents.index', 'cookie', PanelGroup::Settings],
        'docs' => ['', 'book', PanelGroup::Help],
    ];

    /**
     * @return list<NavigationItem>
     */
    public function items(): array
    {
        $items = [];

        foreach (self::SECTIONS as $key => [$route, $icon, $group]) {
            $items[] = new NavigationItem(
                $route !== '' ? $route : DocumentationRoutes::showName(DocumentationSystem::Docs),
                PackageText::get("panel.sections.{$key}.label"),
                $icon,
                $group->value,
                PackageText::get("panel.sections.{$key}.description"),
            );
        }

        return $items;
    }
}
