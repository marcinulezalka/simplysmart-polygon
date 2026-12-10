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

namespace Simplysmart\Polygon\Navigation;

use Illuminate\Http\Request;
use Illuminate\Routing\Router;
use Illuminate\Routing\UrlGenerator;
use Simplysmart\Polygon\Models\ZoneAccount;
use Simplysmart\Polygon\Permissions\RoutePermissions;
use Simplysmart\Polygon\Zones\ZoneDefinition;

/**
 * Nawigacja strefy według uprawnień: z listy pozycji zostają te, których trasa istnieje i którą konto może otworzyć
 * w swoim bieżącym kontekście (Permissions\RoutePermissions — uprawnienia z middleware trasy), w kolejności listy.
 * Pozycja jest bieżąca, gdy żądanie trafiło w jej trasę albo w trasę o nazwie z jej prefiksem sekcji
 * (`organizations.index` → `organizations.*`).
 */
final readonly class ZoneNavigation
{
    public function __construct(
        private Router $router,
        private UrlGenerator $url,
        private RoutePermissions $permissions,
    ) {}

    /**
     * @param list<NavigationItem> $items
     *
     * @return list<VisibleNavigationItem>
     */
    public function visible(ZoneDefinition $zone, ZoneAccount $account, array $items, ?Request $request = null): array
    {
        $visible = [];

        foreach ($items as $item) {
            $name = $zone->routeName($item->route);

            if (! $this->router->has($name)) {
                continue;
            }

            $url = $this->url->route($name);

            if ($this->permissions->canOpen($account, $zone->guard, $url)) {
                $visible[] = new VisibleNavigationItem($item, $url, $request?->routeIs($name, self::section($zone, $item)) ?? false);
            }
        }

        return $visible;
    }

    /**
     * Widoczne pozycje (visible()) pogrupowane etykietą grupy, w kolejności pozycji — dla pasków bocznych stref.
     *
     * @param list<NavigationItem> $items
     *
     * @return array<string, list<VisibleNavigationItem>>
     */
    public function grouped(ZoneDefinition $zone, ZoneAccount $account, array $items, ?Request $request = null): array
    {
        $groups = [];

        foreach ($this->visible($zone, $account, $items, $request) as $section) {
            $groups[$section->item->group][] = $section;
        }

        return $groups;
    }

    /**
     * Wzorzec nazw tras sekcji pozycji: `<strefa>.<pierwszy człon trasy>.*`; pozycja jednoczłonowa nie ma sekcji.
     */
    private static function section(ZoneDefinition $zone, NavigationItem $item): string
    {
        $segments = explode('.', $item->route);

        return count($segments) > 1 ? $zone->routeName($segments[0]) . '.*' : $zone->routeName($item->route);
    }
}
