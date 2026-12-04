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
use Simplysmart\Polygon\Attributes\CustomAttributes;
use Simplysmart\Polygon\Database\ColumnNames;
use Simplysmart\Polygon\Http\StatusMessage;
use Simplysmart\Polygon\Localization\PackageText;
use Simplysmart\Polygon\Models\Dictionaries\Country;
use Simplysmart\Polygon\Models\Organization;
use Simplysmart\Polygon\Organizations\OrganizationChangeRejected;
use Simplysmart\Polygon\Organizations\OrganizationForm;
use Simplysmart\Polygon\Organizations\OrganizationLogo;
use Simplysmart\Polygon\Organizations\OrganizationManagement;
use Simplysmart\Polygon\Panel\ManagedAccounts;
use Simplysmart\Polygon\Queries\Organizations\OrganizationUnitTypeList;
use Simplysmart\Polygon\Organizations\OrganizationUnitTypeManagement;
use Simplysmart\Polygon\Models\OrganizationUnitType;
use Simplysmart\Polygon\Panel\PanelScreen;
use Simplysmart\Polygon\Queries\Organizations\OrganizationList;
use Simplysmart\Polygon\Queries\Organizations\OrganizationMembers;
use Simplysmart\Polygon\Zones\PolygonPermission;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * Sekcja „Organizacje” panelu: drzewo organizacji z liczbą członków i karta organizacji z danymi firmy i członkami
 * (`organizations.view`), zakładanie, zmiana danych i miejsca w drzewie, wyłączenie i włączenie
 * (`organizations.manage`, Organizations\OrganizationManagement) z polami dodatkowymi (Attributes\CustomAttributes). Nic nie
 * jest usuwane.
 */
final readonly class OrganizationController
{
    public const string INDEX = 'organizations.index';

    public const string SHOW = 'organizations.show';

    private const string PARENT = 'parent';

    private const string UNIT_TYPE = 'unit_type';

    public function __construct(
        private PanelScreen $screen,
        private OrganizationList $organizations,
        private OrganizationManagement $management,
        private OrganizationMembers $members,
        private ManagedAccounts $managed,
        private OrganizationUnitTypeList $types,
        private OrganizationUnitTypeManagement $unitTypes,
        private OrganizationForm $form,
        private OrganizationLogo $logos,
        private CustomAttributes $attributes,
        private ViewFactory $views,
        private Redirector $redirect,
    ) {}

    public function index(Request $request): View
    {
        return $this->views->make('polygon::panel.organizations.index', [
            ...$this->screen->data($request),
            'tree' => $this->organizations->tree(),
            'canManage' => $this->screen->can(PolygonPermission::OrganizationsManage),
        ]);
    }

    public function create(Request $request): View
    {
        $parent = $request->string(self::PARENT)->toString();

        return $this->form($request, null, $parent !== '' ? $this->organizations->find($parent) : null);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $this->validated($request);
        $type = $this->unitType($request, null);

        try {
            $organization = $this->management->create($this->form->data($validated), $this->parent($request));
            $this->unitTypes->assign($organization, $type);
            $this->attributes->save($organization, CustomAttributes::fromInput($validated[CustomAttributes::FIELD] ?? null));
        } catch (OrganizationChangeRejected) {
            return $this->rejected();
        }

        return $this->redirect->route($this->screen->route(self::SHOW), ['organization' => $organization->token])
            ->with(StatusMessage::KEY, PackageText::get('panel.organizations.created', ['name' => $organization->name]));
    }

    public function show(Request $request, string $organization): View
    {
        $found = $this->find($organization);

        return $this->form($request, $found, $found->parent);
    }

    public function update(Request $request, string $organization): RedirectResponse
    {
        $found = $this->find($organization);
        $validated = $this->validated($request);
        $type = $this->unitType($request, $found);

        try {
            $this->management->update($found, $this->form->data($validated), $this->parent($request));
            $this->unitTypes->assign($found, $type);
            $this->attributes->save($found, CustomAttributes::fromInput($validated[CustomAttributes::FIELD] ?? null));
        } catch (OrganizationChangeRejected) {
            return $this->rejected();
        }

        return $this->redirect->route($this->screen->route(self::SHOW), ['organization' => $found->token])
            ->with(StatusMessage::KEY, PackageText::get('panel.organizations.updated', ['name' => $found->name]));
    }

    public function activate(Request $request, string $organization): RedirectResponse
    {
        $found = $this->find($organization);
        $active = $request->boolean('active');

        try {
            $this->management->setActive($found, $active);
        } catch (OrganizationChangeRejected) {
            return $this->rejected();
        }

        return $this->redirect->back()
            ->with(StatusMessage::KEY, PackageText::get($active ? 'panel.organizations.enabled' : 'panel.organizations.disabled', ['name' => $found->name]));
    }

    /**
     * @return array<array-key, mixed>
     */
    private function validated(Request $request): array
    {
        $rules = [...$this->form->rules(), self::PARENT => ['nullable', 'string', 'max:64'], self::UNIT_TYPE => ['nullable', 'string', 'max:64']];

        return $request->validate([...$rules, ...CustomAttributes::rules()], [], PackageText::attributes('panel.organizations.fields', array_keys($rules)));
    }

    private function form(Request $request, ?Organization $organization, ?Organization $parent): View
    {
        $countries = Country::query();
        $countries->where(ColumnNames::IS_ACTIVE, true)->orderBy(ColumnNames::NAME);

        return $this->views->make('polygon::panel.organizations.form', [
            ...$this->screen->data($request),
            'organization' => $organization,
            'parent' => $parent,
            'parents' => $this->organizations->placeable($organization),
            'countries' => $countries->get(),
            'members' => $organization !== null ? $this->members->of($organization) : [],
            'customAttributes' => $organization !== null ? $this->attributes->of($organization) : [],
            'logoVersion' => $organization !== null ? $this->logos->version($organization) : null,
            'inheritedLogo' => $organization !== null && $this->logos->version($organization) === null ? $this->logos->inherited($organization)['organization'] ?? null : null,
            'memberZones' => $this->managed->zones(),
            'unitTypes' => $this->types->active(),
            'canManage' => $this->screen->can(PolygonPermission::OrganizationsManage),
        ]);
    }

    private function parent(Request $request): ?Organization
    {
        $token = $request->string(self::PARENT)->toString();

        return $token === '' ? null : ($this->organizations->find($token) ?? throw new NotFoundHttpException());
    }

    /**
     * Typ jednostki z formularza: włączony albo dotychczasowy typ organizacji; pusty — bez typu.
     */
    private function unitType(Request $request, ?Organization $organization): ?OrganizationUnitType
    {
        $token = $request->string(self::UNIT_TYPE)->toString();
        $type = $token === '' ? null : ($this->types->find($token) ?? throw new NotFoundHttpException());

        if ($type !== null && $type->is_active !== true && $type->id !== $organization?->getAttribute(Organization::UNIT_TYPE_ID)) {
            throw new NotFoundHttpException();
        }

        return $type;
    }

    private function find(string $token): Organization
    {
        return $this->organizations->find($token) ?? throw new NotFoundHttpException();
    }

    private function rejected(): RedirectResponse
    {
        return $this->redirect->back()->withInput()->withErrors([self::PARENT => PackageText::get('panel.organizations.rejected')]);
    }
}
