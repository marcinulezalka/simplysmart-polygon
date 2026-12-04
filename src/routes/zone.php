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

use Illuminate\Support\Facades\Route;
use Simplysmart\Polygon\Enums\LegalDocumentType;
use Simplysmart\Polygon\Http\Controllers\Panel\AccountActionController;
use Simplysmart\Polygon\Http\Controllers\Panel\AdministratorController;
use Simplysmart\Polygon\Http\Controllers\Panel\AuditController;
use Simplysmart\Polygon\Http\Controllers\Panel\ConsentController;
use Simplysmart\Polygon\Http\Controllers\Panel\DashboardController;
use Simplysmart\Polygon\Http\Controllers\Panel\DictionaryActionController;
use Simplysmart\Polygon\Http\Controllers\Panel\DictionaryController;
use Simplysmart\Polygon\Http\Controllers\Panel\DictionaryUpdateController;
use Simplysmart\Polygon\Http\Controllers\Panel\LegalDocumentController;
use Simplysmart\Polygon\Http\Controllers\Panel\OrganizationController;
use Simplysmart\Polygon\Http\Controllers\Panel\OrganizationLogoController;
use Simplysmart\Polygon\Http\Controllers\Panel\OrganizationMemberController;
use Simplysmart\Polygon\Http\Controllers\Panel\OwnerController;
use Simplysmart\Polygon\Http\Controllers\Panel\SearchController;
use Simplysmart\Polygon\Http\Controllers\Panel\TaskController;
use Simplysmart\Polygon\Http\Controllers\Panel\TranslationController;
use Simplysmart\Polygon\Http\Controllers\Panel\UnitTypeController;
use Simplysmart\Polygon\Http\Controllers\Panel\ZoneController;
use Simplysmart\Polygon\Panel\AccountAction;
use Simplysmart\Polygon\Panel\DictionaryTab;
use Simplysmart\Polygon\Panel\PanelNavigation;
use Simplysmart\Polygon\Zones\PolygonPermission;
use Simplysmart\Polygon\Zones\ZonePermission;

/*
 * Panel zarządzania strefy `polygon` (poziom Authenticated, docs/panel.md): ścieżki względne i krótkie nazwy — prefiks
 * `polygon.` daje mechanizm stref. Sekcja z uprawnieniem dostaje middleware Zones\ZonePermission::middleware(), a nawigacja
 * pokazuje ją tylko kontom, które mogą ją otworzyć (Panel\PanelNavigation).
 */
Route::get('dashboard', DashboardController::class)->name(PanelNavigation::DASHBOARD);
Route::get('search', SearchController::class)->middleware('throttle:60,1')->name(SearchController::INDEX);

Route::get('tasks', [TaskController::class, 'index'])->name(TaskController::INDEX);
Route::middleware('throttle:60,1')->prefix('tasks')->name('tasks.')->group(static function (): void {
    Route::post('/', [TaskController::class, 'store'])->name('store');
    Route::put('{task}', [TaskController::class, 'update'])->name('update');
    Route::post('{task}/start', [TaskController::class, 'start'])->name('start');
    Route::post('{task}/check', [TaskController::class, 'check'])->name('check');
    Route::post('{task}/toggle', [TaskController::class, 'toggle'])->name('toggle');
    Route::delete('{task}', [TaskController::class, 'destroy'])->name('destroy');
});

Route::get('zones', [ZoneController::class, 'index'])->middleware(ZonePermission::middleware(PolygonPermission::ZonesView))->name(ZoneController::INDEX);
Route::get('zones/{managedZone}/accounts', [ZoneController::class, 'accounts'])->middleware(ZonePermission::middleware(PolygonPermission::AccountsView))->name(ZoneController::ACCOUNTS);
Route::post('zones/{managedZone}/accounts/{account}/{action}', AccountActionController::class)
    ->whereIn('action', array_column(AccountAction::cases(), 'value'))
    ->middleware([ZonePermission::middleware(PolygonPermission::AccountsManage), 'throttle:30,1'])
    ->name('zones.accounts.action');

Route::get('organizations', [OrganizationController::class, 'index'])->middleware(ZonePermission::middleware(PolygonPermission::OrganizationsView))->name(OrganizationController::INDEX);
Route::middleware([ZonePermission::middleware(PolygonPermission::OrganizationsManage)])->group(static function (): void {
    Route::get('organizations/create', [OrganizationController::class, 'create'])->name('organizations.create');
    Route::post('organizations', [OrganizationController::class, 'store'])->middleware('throttle:30,1')->name('organizations.store');
    Route::put('organizations/{organization}', [OrganizationController::class, 'update'])->middleware('throttle:30,1')->name('organizations.update');
    Route::post('organizations/{organization}/active', [OrganizationController::class, 'activate'])->middleware('throttle:30,1')->name('organizations.active');
    Route::post('organizations/{organization}/members', [OrganizationMemberController::class, 'store'])->middleware('throttle:30,1')->name('organizations.members.store');
    Route::delete('organizations/{organization}/members/{managedZone}/{account}', [OrganizationMemberController::class, 'destroy'])->middleware('throttle:30,1')->name('organizations.members.destroy');
    Route::post('organizations/{organization}/logo', [OrganizationLogoController::class, 'store'])->middleware('throttle:30,1')->name('organizations.logo.store');
    Route::delete('organizations/{organization}/logo', [OrganizationLogoController::class, 'destroy'])->middleware('throttle:30,1')->name('organizations.logo.destroy');
});
Route::get('organizations/{organization}/logo', [OrganizationLogoController::class, 'show'])->middleware(ZonePermission::middleware(PolygonPermission::OrganizationsView))->name('organizations.logo');
Route::get('organizations/{organization}', [OrganizationController::class, 'show'])->middleware(ZonePermission::middleware(PolygonPermission::OrganizationsView))->name(OrganizationController::SHOW);

Route::get('owners', [OwnerController::class, 'index'])->middleware(ZonePermission::middleware(PolygonPermission::OwnersView))->name(OwnerController::INDEX);
Route::post('owners', [OwnerController::class, 'store'])->middleware([ZonePermission::middleware(PolygonPermission::OwnersAssign), 'throttle:10,1'])->name('owners.store');

Route::get('administrators', [AdministratorController::class, 'index'])->middleware(ZonePermission::middleware(PolygonPermission::AccountsView))->name(AdministratorController::INDEX);
Route::post('administrators', [AdministratorController::class, 'store'])->middleware([ZonePermission::middleware(PolygonPermission::UsersManage), 'throttle:10,1'])->name('administrators.store');
Route::middleware([ZonePermission::middleware(PolygonPermission::RolesManage), 'throttle:30,1'])->group(static function (): void {
    Route::post('administrators/{account}/roles', [AdministratorController::class, 'assign'])->name('administrators.roles.assign');
    Route::delete('administrators/{account}/roles/{role}', [AdministratorController::class, 'revoke'])->name('administrators.roles.revoke');
});

Route::get('settings/unit-types', [UnitTypeController::class, 'index'])->middleware(ZonePermission::middleware(PolygonPermission::SettingsView))->name(UnitTypeController::INDEX);
Route::middleware([ZonePermission::middleware(PolygonPermission::SettingsManage), 'throttle:30,1'])->group(static function (): void {
    Route::post('settings/unit-types', [UnitTypeController::class, 'store'])->name('unit-types.store');
    Route::put('settings/unit-types/{unitType}', [UnitTypeController::class, 'update'])->name('unit-types.update');
    Route::post('settings/unit-types/{unitType}/active', [UnitTypeController::class, 'activate'])->name('unit-types.active');
});

Route::get('settings/consents', ConsentController::class)->middleware(ZonePermission::middleware(PolygonPermission::SettingsView))->name(ConsentController::INDEX);
Route::get('audit', AuditController::class)->middleware(ZonePermission::middleware(PolygonPermission::AuditView))->name(AuditController::INDEX);

$documents = array_column(LegalDocumentType::cases(), 'value');

Route::get('settings/legal/{document?}', [LegalDocumentController::class, 'index'])->whereIn('document', $documents)->middleware(ZonePermission::middleware(PolygonPermission::SettingsView))->name(LegalDocumentController::INDEX);
Route::middleware([ZonePermission::middleware(PolygonPermission::SettingsManage), 'throttle:60,1'])->group(static function () use ($documents): void {
    Route::put('settings/legal/{document}', [LegalDocumentController::class, 'update'])->whereIn('document', $documents)->name('legal-documents.update');
    Route::post('settings/legal/{document}/publish', [LegalDocumentController::class, 'publish'])->whereIn('document', $documents)->name('legal-documents.publish');
});

Route::get('settings/dictionary-updates', [DictionaryUpdateController::class, 'index'])->middleware(ZonePermission::middleware(PolygonPermission::DictionariesView))->name(DictionaryUpdateController::INDEX);
Route::middleware([ZonePermission::middleware(PolygonPermission::DictionariesManage), 'throttle:60,1'])->group(static function (): void {
    Route::post('settings/dictionary-updates/{dictionaryRequest}/approve', [DictionaryUpdateController::class, 'approve'])->name('dictionary-updates.approve');
    Route::post('settings/dictionary-updates/{dictionaryRequest}/reject', [DictionaryUpdateController::class, 'reject'])->name('dictionary-updates.reject');
});

Route::get('settings/dictionaries/{tab?}', DictionaryController::class)->whereIn('tab', array_column(DictionaryTab::cases(), 'value'))->middleware(ZonePermission::middleware(PolygonPermission::DictionariesView))->name(DictionaryController::INDEX);
Route::middleware([ZonePermission::middleware(PolygonPermission::DictionariesView), 'throttle:60,1'])->prefix('settings/dictionaries/translations')->name('dictionaries.translations.')->group(static function (): void {
    Route::get('download/{language}', [TranslationController::class, 'download'])->where('language', '[a-z]{2,3}(?:[_-][A-Za-z]{2,4})?')->name('download');
    Route::get('template', [TranslationController::class, 'template'])->name('template');
    Route::get('export', [TranslationController::class, 'export'])->name('export');
});
Route::middleware([ZonePermission::middleware(PolygonPermission::DictionariesManage), 'throttle:60,1'])->prefix('settings/dictionaries')->name('dictionaries.')->group(static function (): void {
    Route::post('entries/{dictionary}/{code}/toggle', [DictionaryActionController::class, 'toggle'])->whereIn('dictionary', ['countries', 'languages', 'currencies'])->name('toggle');
    Route::post('exchange-rates', [DictionaryActionController::class, 'addRate'])->name('exchange-rates.store');
    Route::post('exchange-rates/sync', [DictionaryActionController::class, 'syncRates'])->middleware('throttle:6,1')->name('exchange-rates.sync');
    Route::delete('exchange-rates/{rate}', [DictionaryActionController::class, 'removeRate'])->name('exchange-rates.destroy');
    Route::post('holidays', [DictionaryActionController::class, 'addHoliday'])->name('holidays.store');
    Route::post('holidays/sync', [DictionaryActionController::class, 'syncHolidays'])->middleware('throttle:6,1')->name('holidays.sync');
    Route::delete('holidays/{country}/{holiday}', [DictionaryActionController::class, 'removeHoliday'])->where('country', '[A-Za-z]{2}')->name('holidays.destroy');
    Route::post('tax-rates', [DictionaryActionController::class, 'addTaxRate'])->name('tax-rates.store');
    Route::post('translations', [TranslationController::class, 'import'])->name('translations.import');
    Route::put('tax-rates/{country}/{rate}', [DictionaryActionController::class, 'endTaxRate'])->where('country', '[A-Za-z]{2}')->name('tax-rates.end');
});
