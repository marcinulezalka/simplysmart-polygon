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

use Illuminate\Support\Facades\Route;
use RuntimeException;
use Simplysmart\Polygon\Auth\SignIn\Steps\EmailCodeStep;
use Simplysmart\Polygon\Auth\SignIn\Steps\PinSetupStep;
use Simplysmart\Polygon\Auth\SignIn\Steps\PinStep;
use Simplysmart\Polygon\Contracts\ZoneRegistry;
use Simplysmart\Polygon\Http\SignInRoutes;

/**
 * Rejestracja tras logowania (Http\SignInRoutes::register) czyta tylko routeKey() kroków, bez tworzenia ich
 * instancji — regresja błędu, przez który `config:cache` (drugi boot aplikacji w tym samym procesie,
 * Illuminate\Foundation\Console\ConfigCacheCommand::getFreshConfiguration) wywalał się na brakującym HmacKey,
 * bo rejestracja tras eagerly budowała kroki logowania (EmailCodeStep → LoginChallengeService →
 * LoginCodeGenerator → HmacKey) tylko po to, żeby poznać ich klucz do adresu. Kroki są tu związane z atrapą
 * rzucającą wyjątek — gdyby rejestracja znów je tworzyła, test by to złapał nawet mimo wcześniej
 * rozwiązanych (i zbuforowanych jako singletony) prawdziwych zależności.
 */
class SignInRouteRegistrationTest extends ZoneTestCase
{
    public function test_it_does_not_construct_sign_in_steps(): void
    {
        foreach ([EmailCodeStep::class, PinStep::class, PinSetupStep::class] as $step) {
            $this->app->bind($step, static function () use ($step): never {
                throw new RuntimeException("Rejestracja tras nie powinna tworzyć instancji kroku [{$step}].");
            });
        }

        $zone = $this->app->make(ZoneRegistry::class)->get('alpha');

        $this->app->make(SignInRoutes::class)->register($zone);

        $names = array_map(static fn($route): ?string => $route->getName(), Route::getRoutes()->getRoutes());

        $this->assertContains('auth.code', $names);
    }
}
