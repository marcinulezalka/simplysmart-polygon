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

namespace Simplysmart\Polygon\Tests\Integration\Permissions;

use Illuminate\Support\Facades\Artisan;
use Simplysmart\Polygon\Database\ColumnNames;
use Simplysmart\Polygon\Database\Seeders\HeroOrganizationSeeder;
use Simplysmart\Polygon\Install\Installer;
use Simplysmart\Polygon\Models\Permissions\Permission;
use Simplysmart\Polygon\Models\Permissions\Role;
use Simplysmart\Polygon\Permissions\PermissionTables;
use Simplysmart\Polygon\Tests\Integration\Zones\ZoneTestCase;

/**
 * `polygon:permissions:sync`: przywraca usunięte uprawnienia i role z plików, wpisy spoza plików tylko raportuje,
 * a z `--prune` usuwa miękko (na produkcji tylko z `--force`); `--zone` zawęża do strefy.
 */
class SyncPermissionsCommandTest extends ZoneTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(HeroOrganizationSeeder::class);
        $this->app->make(Installer::class)->install();
    }

    public function test_entries_from_the_files_are_restored_and_others_reported(): void
    {
        $this->zoneRole('support')->delete();
        $stray = $this->stray();

        $this->command('polygon:permissions:sync', ['--zone' => 'polygon'])
            ->expectsOutputToContain('polygon: nowe 0, przywrócone 1, spoza plików 1')
            ->expectsOutputToContain('spoza plików: permission:stray.permission (usuń przez --prune)')
            ->assertSuccessful();

        $this->assertFalse($this->zoneRole('support')->trashed());
        $this->assertFalse($stray->refresh()->trashed());
        $this->assertTrue($this->zoneRole('support')->hasPermissionTo('dictionaries.view', 'polygon'));
    }

    public function test_prune_soft_deletes_entries_outside_the_files(): void
    {
        $stray = $this->stray();
        $role = (new Role())->forceFill([ColumnNames::NAME => 'stray', PermissionTables::GUARD_NAME => 'polygon', ColumnNames::IS_ACTIVE => true]);
        $role->save();

        $this->command('polygon:permissions:sync', ['--zone' => 'polygon', '--prune' => true])
            ->expectsConfirmation('Usunąć uprawnienia i role, których nie ma w plikach?', 'yes')
            ->expectsOutputToContain('usunięte: role:stray')
            ->assertSuccessful();

        $this->assertTrue($stray->refresh()->trashed());
        $this->assertTrue($role->refresh()->trashed());
        $this->assertFalse($this->zoneRole('hero')->trashed());
    }

    public function test_prune_in_production_needs_force(): void
    {
        $stray = $this->stray();
        $this->app['env'] = 'production';

        $this->assertSame(1, Artisan::call('polygon:permissions:sync', ['--prune' => true]));
        $this->assertFalse($stray->refresh()->trashed());

        $this->assertSame(0, Artisan::call('polygon:permissions:sync', ['--prune' => true, '--force' => true]));
        $this->assertTrue($stray->refresh()->trashed());
    }

    public function test_an_unknown_zone_fails(): void
    {
        $this->assertSame(1, Artisan::call('polygon:permissions:sync', ['--zone' => 'unknown']));
    }

    private function stray(): Permission
    {
        $permission = (new Permission())->forceFill([ColumnNames::NAME => 'stray.permission', PermissionTables::GUARD_NAME => 'polygon', ColumnNames::IS_ACTIVE => true]);
        $permission->save();

        return $permission;
    }

    private function zoneRole(string $name): Role
    {
        return Role::withTrashed()->where(ColumnNames::NAME, $name)->where(PermissionTables::GUARD_NAME, 'polygon')->firstOrFail();
    }
}
