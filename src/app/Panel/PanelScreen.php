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

use Illuminate\Http\Request;
use Simplysmart\Polygon\Contracts\CurrentAccount;
use Simplysmart\Polygon\Contracts\CurrentZone;
use Simplysmart\Polygon\Navigation\VisibleNavigationItem;
use Simplysmart\Polygon\Navigation\ZoneNavigation;
use Simplysmart\Polygon\Profile\AccountProfile;
use Simplysmart\Polygon\Profile\AvatarData;
use Simplysmart\Polygon\Permissions\RoutePermissions;
use Simplysmart\Polygon\Zones\PolygonPermission;

/**
 * Dane layoutu panelu (`polygon::layouts.panel`) dla bieżącego konta: widoczne sekcje pogrupowane do szuflady
 * nawigacji. Kontroler ekranu panelu dokłada je do widoku (`...$screen->data($request)`).
 */
final readonly class PanelScreen
{
    public function __construct(
        private CurrentZone $zone,
        private CurrentAccount $account,
        private ZoneNavigation $navigation,
        private PanelNavigation $sections,
        private AccountProfile $profile,
    ) {}

    /**
     * @return array{navigation: array<string, list<VisibleNavigationItem>>, sections: list<VisibleNavigationItem>}
     */
    public function data(Request $request): array
    {
        $sections = $this->navigation->visible($this->zone->get(), $this->account->require(), $this->sections->items(), $request);
        $groups = [];

        foreach (PanelGroup::cases() as $group) {
            $items = array_values(array_filter($sections, static fn(VisibleNavigationItem $section): bool => $section->item->group === $group->value));

            if ($items !== []) {
                $groups[$group->label()] = $items;
            }
        }

        return ['navigation' => $groups, 'sections' => $sections];
    }

    /**
     * Czy bieżące konto ma uprawnienie w strefie (w zespole i roli ustawionych dla żądania) — np. przycisk zmiany na ekranie
     * dostępnym do podglądu.
     */
    public function can(PolygonPermission $permission): bool
    {
        return RoutePermissions::grants($this->account->require(), $this->zone->get()->guard, [$permission->value]);
    }

    /**
     * Awatar zalogowanego konta do górnego paska panelu.
     */
    public function avatar(): AvatarData
    {
        return $this->profile->avatar($this->zone->get(), $this->account->require());
    }

    /**
     * Nazwa zalogowanego konta (imię i nazwisko, bez niego adres e-mail).
     */
    public function accountName(): string
    {
        $account = $this->account->require();

        return $account->displayName() !== '' ? $account->displayName() : $account->emailAddress();
    }

    /**
     * Nazwa trasy strefy `polygon` z krótkiej nazwy (`legal-documents.index` → `polygon.legal-documents.index`).
     */
    public function route(string $name): string
    {
        return $this->zone->get()->routeName($name);
    }
}
