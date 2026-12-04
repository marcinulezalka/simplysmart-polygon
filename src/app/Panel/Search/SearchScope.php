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

namespace Simplysmart\Polygon\Panel\Search;

use Simplysmart\Polygon\Contracts\HasLabel;
use Simplysmart\Polygon\Localization\PackageText;
use Simplysmart\Polygon\Zones\PolygonPermission;

/**
 * Zakres wyszukiwarki panelu (Panel\Search\PanelSearch): sekcje panelu i źródła danych, każde z uprawnieniem, bez
 * którego konto go nie przeszukuje (sekcje — widoczne dla konta, bez osobnego uprawnienia).
 */
enum SearchScope: string implements HasLabel
{
    case Pages = 'pages';
    case Organizations = 'organizations';
    case Administrators = 'administrators';
    case Countries = 'countries';
    case Languages = 'languages';
    case Currencies = 'currencies';

    public function permission(): ?PolygonPermission
    {
        return match ($this) {
            self::Pages => null,
            self::Organizations => PolygonPermission::OrganizationsView,
            self::Administrators => PolygonPermission::AccountsView,
            self::Countries, self::Languages, self::Currencies => PolygonPermission::DictionariesView,
        };
    }

    public function icon(): string
    {
        return match ($this) {
            self::Pages => 'dashboard',
            self::Organizations => 'organizations',
            self::Administrators => 'people',
            self::Countries, self::Languages, self::Currencies => 'globe',
        };
    }

    public function label(): string
    {
        return PackageText::get('panel.search.scopes.' . $this->value);
    }
}
