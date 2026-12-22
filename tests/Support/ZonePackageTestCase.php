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

namespace Simplysmart\Polygon\Tests\Support;

use Illuminate\Support\Facades\Mail;
use Illuminate\Testing\TestResponse;
use Simplysmart\Polygon\Contracts\ZoneRegistry;
use Simplysmart\Polygon\Database\Seeders\HeroOrganizationSeeder;
use Simplysmart\Polygon\Mail\LoginCodeMail;
use Simplysmart\Polygon\Models\Organization;
use Simplysmart\Polygon\Models\ZoneAccount;
use Simplysmart\Polygon\Organizations\OrganizationMembership;
use Simplysmart\Polygon\Permissions\OrganizationRoles;
use Simplysmart\Polygon\Zones\ZoneDefinition;
use Tests\TestCase;

/**
 * Baza testów integracyjnych paczki strefy (`tests/Integration` paczki uruchamiane z projektu — autoload tylko
 * polygonu): konta strefy przez jej komendę `<strefa>:account:create` (zoneAccount(), z rolami w organizacjach —
 * zoneStaff()) i logowanie przez ekrany strefy — kod z poczty (signInCode()), potem nadanie PIN-u (signInAs()) albo
 * podanie istniejącego (signInWithPin()); nowa instalacja z zalogowanym kontem — signInFresh(). Strefa — z przestrzeni nazw testu `<Vendor>\<Strefa>\Tests\…` (konwencja
 * prefiksu strefy w paczce, docs/strefy.md); inna — przez nadpisanie zoneName().
 */
abstract class ZonePackageTestCase extends TestCase
{
    /** PIN nadawany przy logowaniu (signInAs()) i podawany przez signInWithPin(). */
    protected const string PIN = '159357';

    /** Domyślne konto signInFresh(). */
    protected const string FRESH_EMAIL = 'wireframe@example.com';

    protected const string FRESH_NAME = 'Wiktor Wireframe';

    /**
     * Nazwa strefy paczki: drugi człon przestrzeni nazw testu małymi literami.
     */
    protected function zoneName(): string
    {
        return strtolower(explode('\\', static::class)[1] ?? '');
    }

    protected function zone(): ZoneDefinition
    {
        return $this->app->make(ZoneRegistry::class)->get($this->zoneName());
    }

    /**
     * Konto strefy założone komendą strefy (bez ról i organizacji).
     */
    protected function zoneAccount(string $email, string $name): ZoneAccount
    {
        $this->command($this->zoneName() . ':account:create', ['email' => $email, 'name' => $name])->assertSuccessful();
        $model = $this->zone()->accountModel();

        return $model::query()->get()->sole(static fn(ZoneAccount $account): bool => $account->emailAddress() === $email);
    }

    /**
     * Konto strefy z rolami w organizacjach (id organizacji => role) — członkostwo i role zespołu organizacji.
     *
     * @param array<int, list<string>> $roles
     */
    protected function zoneStaff(string $email, string $name, array $roles): ZoneAccount
    {
        $account = $this->zoneAccount($email, $name);

        foreach ($roles as $organizationId => $names) {
            $this->app->make(OrganizationMembership::class)->add($account, Organization::query()->findOrFail($organizationId));
            $this->app->make(OrganizationRoles::class)->assign($account, $names, $organizationId);
        }

        return $account;
    }

    /**
     * Pierwszy etap logowania: adres e-mail i kod z wiadomości (poczta podmieniona — Mail::fake()).
     */
    protected function signInCode(ZoneAccount $account): void
    {
        Mail::fake();
        $this->post(route($this->zone()->routeName('auth.login.store')), ['email' => $account->emailAddress()]);
        $code = '';
        Mail::assertSent(LoginCodeMail::class, function (LoginCodeMail $mail) use (&$code): bool {
            $code = $mail->code;

            return true;
        });
        $this->post(route($this->zone()->routeName('auth.code.store')), ['code' => $code]);
    }

    /**
     * Logowanie konta bez PIN-u: kod, potem nadanie PIN-u PIN — odpowiedź zapisu PIN-u.
     *
     * @return TestResponse<\Symfony\Component\HttpFoundation\Response>
     */
    protected function signInAs(ZoneAccount $account): TestResponse
    {
        $this->signInCode($account);

        return $this->post(route($this->zone()->routeName('account.pin.define')), ['pin' => static::PIN, 'pin_confirmation' => static::PIN]);
    }

    /**
     * Nowa instalacja (`polygon:install` — role i uprawnienia stref), nowe konto strefy bez ról i zalogowanie go
     * z nadaniem PIN-u — dla testów ekranów konta (domyślnie FRESH_EMAIL i FRESH_NAME).
     */
    protected function signInFresh(string $email = self::FRESH_EMAIL, string $name = self::FRESH_NAME): ZoneAccount
    {
        $this->seed(HeroOrganizationSeeder::class);
        $this->command('polygon:install')->assertSuccessful();
        $account = $this->zoneAccount($email, $name);
        $this->signInAs($account);

        return $account;
    }

    /**
     * Logowanie konta z PIN-em PIN: kod, potem PIN — odpowiedź ekranu PIN-u.
     *
     * @return TestResponse<\Symfony\Component\HttpFoundation\Response>
     */
    protected function signInWithPin(ZoneAccount $account): TestResponse
    {
        $this->signInCode($account);

        return $this->post(route($this->zone()->routeName('auth.pin.store')), ['pin' => static::PIN]);
    }
}
