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

namespace Simplysmart\Polygon\Tests\Integration\Zones;

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Simplysmart\Polygon\Auth\Devices\PeripheralApproval;
use Simplysmart\Polygon\Auth\Devices\TrustedPeripheralRecord;
use Simplysmart\Polygon\Models\Organization;
use Simplysmart\Polygon\Models\ZoneAccount;
use Simplysmart\Polygon\Organizations\OrganizationMembership;
use Simplysmart\Polygon\Permissions\OrganizationRoles;
use Simplysmart\Polygon\Tests\Fixtures\Zones\AlphaAccount;

/**
 * Urządzenia peryferyjne stacji: zgłoszenie tylko z zaufanego urządzenia konta (kamera z identyfikatorem
 * z przeglądarki, bez powtórzeń), zatwierdzenie kontem z `peripherals.approve` w organizacji zgłoszenia, usunięcie
 * przez zgłaszającego albo zatwierdzającego, koniec urządzeń razem ze stacją i tabela dla stref sprzed migracji.
 */
class TrustedPeripheralTest extends SignInTestCase
{
    private const string TABLE = 'alpha_trusted_peripherals';

    private const string CAMERA_ID = 'f3a9c1d2e4b5a6978877665544332211';

    public function test_station_reports_a_camera_that_awaits_approval(): void
    {
        $this->account(AlphaAccount::class, pin: self::PIN);
        $cookie = $this->signInRemembering();

        $this->withCookie(self::DEVICE_COOKIE, $cookie)->reportCamera()->assertRedirect('/alpha/account/security#devices');

        $this->assertDatabaseHas(self::TABLE, ['kind' => 'camera', 'name' => 'Tracer FHD WEB007', 'hardware_id' => self::CAMERA_ID, 'approved_at' => null]);
        $this->withCookie(self::DEVICE_COOKIE, $cookie)->get('/alpha/account/security')->assertOk()
            ->assertViewHas('peripherals', fn(array $peripherals): bool => count($peripherals) === 1 && $peripherals[0] instanceof TrustedPeripheralRecord && $peripherals[0]->stationName !== '')
            ->assertViewHas('currentStation', fn(mixed $station): bool => $station !== null)
            ->assertViewHas('pendingPeripherals', null);
    }

    public function test_the_same_camera_is_not_reported_twice(): void
    {
        $this->account(AlphaAccount::class, pin: self::PIN);
        $cookie = $this->signInRemembering();

        $this->withCookie(self::DEVICE_COOKIE, $cookie)->reportCamera();
        $this->withCookie(self::DEVICE_COOKIE, $cookie)->reportCamera('Inna nazwa');

        $this->assertDatabaseCount(self::TABLE, 1);
    }

    public function test_browser_that_is_not_a_station_cannot_report(): void
    {
        $this->signedIn($this->account(AlphaAccount::class), 'alpha')->reportCamera();

        $this->assertSessionError('kind', text('account.peripherals.not_a_station'));
        $this->assertDatabaseCount(self::TABLE, 0);
    }

    public function test_a_camera_needs_its_browser_identifier(): void
    {
        $this->account(AlphaAccount::class, pin: self::PIN);
        $cookie = $this->signInRemembering();

        $this->withCookie(self::DEVICE_COOKIE, $cookie)->post('/alpha/account/devices/peripherals', ['kind' => 'camera', 'name' => 'Kamera']);
        $this->assertNotSame('', $this->sessionError('hardware_id'));

        $this->withCookie(self::DEVICE_COOKIE, $cookie)->post('/alpha/account/devices/peripherals', ['kind' => 'printer', 'name' => 'HP LaserJet']);
        $this->assertDatabaseHas(self::TABLE, ['kind' => 'printer', 'hardware_id' => null]);
        $this->assertDatabaseCount(self::TABLE, 1);
    }

    public function test_approver_of_the_organization_approves_the_report(): void
    {
        $north = $this->organization('Północ');
        $this->reportedIn($north);
        $owner = $this->approver($north);

        $this->signedIn($owner, 'alpha')->get('/alpha/account/security')->assertOk()
            ->assertViewHas('pendingPeripherals', fn(array $pending): bool => count($pending) === 1 && $pending[0] instanceof TrustedPeripheralRecord && $pending[0]->accountName === 'Anna Nowak');
        $this->put('/alpha/account/devices/peripherals/' . $this->peripheralToken() . '/approval')->assertRedirect('/alpha/account/security#devices');

        $this->assertDatabaseHas(self::TABLE, ['approved_by' => $owner->id]);
        $this->assertNotNull(DB::table(self::TABLE)->value('approved_at'));
    }

    public function test_account_without_the_permission_cannot_approve(): void
    {
        $north = $this->organization('Północ');
        $reporter = $this->reportedIn($north);

        $this->signedIn($reporter, 'alpha')->put('/alpha/account/devices/peripherals/' . $this->peripheralToken() . '/approval')->assertForbidden();

        $this->assertNull(DB::table(self::TABLE)->value('approved_at'));
    }

    public function test_approver_of_another_organization_does_not_see_the_report(): void
    {
        $this->reportedIn($this->organization('Północ'));
        $owner = $this->approver($this->organization('Południe'));

        $this->signedIn($owner, 'alpha')->get('/alpha/account/security')->assertViewHas('pendingPeripherals', []);
        $this->put('/alpha/account/devices/peripherals/' . $this->peripheralToken() . '/approval')->assertNotFound();
        $this->delete('/alpha/account/devices/peripherals/' . $this->peripheralToken())->assertNotFound();

        $this->assertDatabaseCount(self::TABLE, 1);
    }

    public function test_reporter_removes_its_peripheral_and_others_cannot(): void
    {
        $reporter = $this->account(AlphaAccount::class, pin: self::PIN);
        $cookie = $this->signInRemembering();
        $this->withCookie(self::DEVICE_COOKIE, $cookie)->reportCamera();
        $token = $this->peripheralToken();
        $other = $this->account(AlphaAccount::class, ['email' => 'other@example.com']);

        $this->signedIn($other, 'alpha')->delete('/alpha/account/devices/peripherals/' . $token)->assertNotFound();
        $this->assertDatabaseCount(self::TABLE, 1);

        $this->signedIn($reporter, 'alpha')->delete('/alpha/account/devices/peripherals/' . $token)->assertRedirect('/alpha/account/security#devices');
        $this->assertDatabaseCount(self::TABLE, 0);
    }

    public function test_peripherals_end_with_their_station(): void
    {
        $this->account(AlphaAccount::class, pin: self::PIN);
        $cookie = $this->signInRemembering();
        $this->withCookie(self::DEVICE_COOKIE, $cookie)->reportCamera();

        $this->delete('/alpha/account/devices');
        $this->get('/alpha/account/security')->assertViewHas('peripherals', []);

        $this->travel(1)->minutes();
        $this->command('polygon:auth:prune')->assertSuccessful();
        $this->assertDatabaseCount(self::TABLE, 0);
    }

    public function test_migration_adds_the_table_to_zones_created_before_it(): void
    {
        Schema::drop(self::TABLE);

        $migration = require dirname(__DIR__, 3) . '/src/database/migrations/2026_12_15_100000_create_zone_trusted_peripherals_tables.php';
        $this->assertInstanceOf(Migration::class, $migration);
        $this->assertTrue(method_exists($migration, 'up'));
        $migration->up();

        $this->assertTrue(Schema::hasTable(self::TABLE));
        $this->assertTrue(Schema::hasTable('beta_trusted_peripherals'));
    }

    /**
     * Konto EMAIL w organizacji zgłasza kamerę ze swojej stacji; zwraca to konto.
     */
    private function reportedIn(Organization $organization): ZoneAccount
    {
        $reporter = $this->account(AlphaAccount::class, pin: self::PIN);
        $this->app->make(OrganizationMembership::class)->add($reporter, $organization);
        $cookie = $this->signInRemembering();
        $this->withCookie(self::DEVICE_COOKIE, $cookie)->reportCamera();
        $this->post(route('alpha.auth.logout'));

        return $reporter;
    }

    /**
     * Właściciel organizacji z uprawnieniem zatwierdzania.
     */
    private function approver(Organization $organization): ZoneAccount
    {
        $owner = $this->account(AlphaAccount::class, ['name' => 'Ola Właścicielka', 'email' => 'owner@example.com']);
        $this->role('owner', 'alpha')->givePermissionTo($this->permission(PeripheralApproval::PERMISSION, 'alpha'));
        $this->app->make(OrganizationMembership::class)->add($owner, $organization);
        $this->app->make(OrganizationRoles::class)->assign($owner, ['owner'], $organization->id);

        return $owner;
    }

    /**
     * @return \Illuminate\Testing\TestResponse<\Symfony\Component\HttpFoundation\Response>
     */
    private function reportCamera(string $name = 'Tracer FHD WEB007'): \Illuminate\Testing\TestResponse
    {
        return $this->post('/alpha/account/devices/peripherals', ['kind' => 'camera', 'name' => $name, 'hardware_id' => self::CAMERA_ID]);
    }

    private function peripheralToken(): string
    {
        $token = DB::table(self::TABLE)->value('token');
        $this->assertIsString($token);

        return $token;
    }
}
