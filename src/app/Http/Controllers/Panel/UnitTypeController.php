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

namespace Simplysmart\Polygon\Http\Controllers\Panel;

use Illuminate\Contracts\View\Factory as ViewFactory;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Redirector;
use Illuminate\Validation\Rule;
use Simplysmart\Polygon\Http\StatusMessage;
use Simplysmart\Polygon\Localization\PackageText;
use Simplysmart\Polygon\Models\Organization;
use Simplysmart\Polygon\Models\OrganizationUnitType;
use Simplysmart\Polygon\Organizations\OrganizationUnitTypeData;
use Simplysmart\Polygon\Organizations\OrganizationUnitTypeManagement;
use Simplysmart\Polygon\Panel\PanelScreen;
use Simplysmart\Polygon\Queries\Organizations\OrganizationUnitTypeList;
use Simplysmart\Polygon\Zones\PolygonPermission;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * Sekcja „Typy jednostek” panelu (`settings.view`): słownik typów jednostek organizacyjnych z prefiksem numeru, ikoną,
 * znacznikami i liczbą jednostek, a z `settings.manage` dodanie, zmiana oraz włączenie i wyłączenie typu
 * (Organizations\OrganizationUnitTypeManagement).
 */
final readonly class UnitTypeController
{
    public const string INDEX = 'unit-types.index';

    public function __construct(
        private PanelScreen $screen,
        private OrganizationUnitTypeList $types,
        private OrganizationUnitTypeManagement $management,
        private ViewFactory $views,
        private Redirector $redirect,
    ) {}

    public function index(Request $request): View
    {
        return $this->views->make('polygon::panel.unit-types', [
            ...$this->screen->data($request),
            'types' => $this->types->all(),
            'icons' => Organization::ICONS,
            'canManage' => $this->screen->can(PolygonPermission::SettingsManage),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $type = $this->management->create($this->data($request));

        return $this->back(PackageText::get('panel.unit_types.created', ['name' => $type->name]));
    }

    public function update(Request $request, string $unitType): RedirectResponse
    {
        $type = $this->find($unitType);
        $this->management->update($type, $this->data($request));

        return $this->back(PackageText::get('panel.unit_types.updated', ['name' => $type->name]));
    }

    public function activate(Request $request, string $unitType): RedirectResponse
    {
        $type = $this->find($unitType);
        $active = $request->boolean('active');
        $this->management->setActive($type, $active);

        return $this->back(PackageText::get($active ? 'panel.unit_types.enabled' : 'panel.unit_types.disabled', ['name' => $type->name]));
    }

    private function data(Request $request): OrganizationUnitTypeData
    {
        $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'number_prefix' => ['nullable', 'string', 'max:' . OrganizationUnitType::PREFIX_MAX_LENGTH, 'regex:/^[A-Za-z0-9\/.-]*$/'],
            'icon' => ['required', 'string', Rule::in(Organization::ICONS)],
        ], [], PackageText::attributes('panel.unit_types.fields', ['name', 'number_prefix', 'icon']));

        return new OrganizationUnitTypeData(
            trim($request->string('name')->toString()),
            $request->string('number_prefix')->toString(),
            $request->string('icon')->toString(),
            $request->boolean('is_internal'),
            $request->boolean('is_public'),
        );
    }

    private function find(string $token): OrganizationUnitType
    {
        return $this->types->find($token) ?? throw new NotFoundHttpException();
    }

    private function back(string $message): RedirectResponse
    {
        return $this->redirect->route($this->screen->route(self::INDEX))->with(StatusMessage::KEY, $message);
    }
}
