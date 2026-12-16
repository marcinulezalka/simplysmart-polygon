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

use Simplysmart\Polygon\Auth\SessionEpoch;
use Simplysmart\Polygon\Contracts\ZoneRegistry;
use Simplysmart\Polygon\Zones\ZoneSessionConfigurator;
use Simplysmart\Polygon\Tests\Fixtures\Zones\AlphaAccount;

/**
 * Contracts\ParallelZoneLogin (Zones\ZoneSessionPeek): odczyt konta zalogowanego w ciasteczku sesji innej strefy,
 * z poziomu żądania obsługiwanego przez zupełnie inną strefę, bez wpływu na sesję/guard bieżącego żądania.
 */
class ParallelZoneLoginTest extends ZoneTestCase
{
    public function test_it_reads_the_account_logged_in_the_other_zones_session(): void
    {
        $account = $this->signedInAlphaCookie();

        $cookie = $this->get('/alpha/page')->assertOk()->getCookie('alpha_session');
        $this->assertNotNull($cookie);

        $this->withCookie('alpha_session', (string) $cookie->getValue())
            ->get('/beta/parallel-alpha')
            ->assertOk()
            ->assertJson(['id' => $account->getKey(), 'beta_guest' => true]);
    }

    public function test_it_returns_null_without_the_other_zones_cookie(): void
    {
        $this->get('/beta/parallel-alpha')->assertOk()->assertJson(['id' => null, 'beta_guest' => true]);
    }

    public function test_it_returns_null_for_a_cookie_that_does_not_match_an_active_session(): void
    {
        $this->withCookie('alpha_session', 'nieznana-wartosc')
            ->get('/beta/parallel-alpha')
            ->assertOk()
            ->assertJson(['id' => null, 'beta_guest' => true]);
    }

    /**
     * Zapisuje w magazynie sesji strefy alpha dane logowania (epokę i klucz guard'a), identycznie jak robi to
     * CompleteSignIn — bez przechodzenia przez realny formularz logowania.
     */
    private function signedInAlphaCookie(): AlphaAccount
    {
        $account = $this->account(AlphaAccount::class);
        $zone = $this->app->make(ZoneRegistry::class)->get('alpha');
        $sessions = $this->app->make(ZoneSessionConfigurator::class);

        $sessions->apply($zone);
        $store = $this->app->make('session')->driver();
        $store->put(SessionEpoch::KEY, $account->authEpoch());
        $store->put($this->app->make('auth')->guard('alpha')->getName(), $account->getKey());
        $sessions->restore();

        return $account;
    }
}
