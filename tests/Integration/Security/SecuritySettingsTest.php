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

namespace Simplysmart\Polygon\Tests\Integration\Security;

use Illuminate\Config\Repository;
use Illuminate\Http\Middleware\TrustProxies;
use Illuminate\Support\Facades\Route;
use RuntimeException;
use Simplysmart\Polygon\Contracts\BlindIndex;
use Simplysmart\Polygon\Providers\SecurityServiceProvider;
use Simplysmart\Polygon\Security\HmacKey;
use Simplysmart\Polygon\Support\PolygonConfig;
use Tests\TestCase;

/**
 * Ustawienia bezpieczeństwa z configu (Providers\SecurityServiceProvider): klucz HMAC (POLYGON_HMAC_KEY, inaczej APP_KEY)
 * i zaufane proxy (POLYGON_TRUSTED_PROXIES, `*` — każde) — adres klienta z X-Forwarded-For tylko od zaufanego proxy.
 */
class SecuritySettingsTest extends TestCase
{
    private const string PROXY = '10.0.0.2';

    private const string CLIENT = '203.0.113.7';

    private const string IP_PAGE = '/_client-ip';

    protected function tearDown(): void
    {
        TrustProxies::flushState();
        parent::tearDown();
    }

    public function test_the_hmac_key_prefers_its_own_setting_over_app_key(): void
    {
        $key = HmacKey::fromConfig(new Repository(['app' => ['key' => 'app-key'], 'polygon' => ['security' => ['hmac_key' => 'own-key']]]));

        $this->assertSame('own-key', $key->value);
    }

    public function test_without_its_own_setting_the_hmac_key_is_app_key_so_existing_indexes_stay_valid(): void
    {
        $this->assertSame(hash_hmac('sha256', 'anna@example.com', config()->string('app.key')), $this->app->make(BlindIndex::class)->hash('anna@example.com'));
    }

    public function test_the_hmac_key_needs_some_key(): void
    {
        $this->expectException(RuntimeException::class);

        HmacKey::fromConfig(new Repository(['app' => ['key' => ''], 'polygon' => ['security' => ['hmac_key' => '']]]));
    }

    public function test_the_client_address_comes_from_a_trusted_proxy_only(): void
    {
        Route::get(self::IP_PAGE, static fn(): string => (string) request()->ip());
        $headers = ['X-Forwarded-For' => self::CLIENT];
        $server = ['REMOTE_ADDR' => self::PROXY];

        $this->withServerVariables($server)->get(self::IP_PAGE, $headers)->assertSeeText(self::PROXY);

        config([PolygonConfig::TRUSTED_PROXIES => [self::PROXY]]);
        $this->bootProvider();

        $this->withServerVariables($server)->get(self::IP_PAGE, $headers)->assertSeeText(self::CLIENT);
    }

    public function test_a_star_trusts_any_proxy(): void
    {
        Route::get(self::IP_PAGE, static fn(): string => (string) request()->ip());

        config([PolygonConfig::TRUSTED_PROXIES => ['*']]);
        $this->bootProvider();

        $this->withServerVariables(['REMOTE_ADDR' => '192.0.2.50'])->get(self::IP_PAGE, ['X-Forwarded-For' => self::CLIENT])->assertSeeText(self::CLIENT);
    }

    private function bootProvider(): void
    {
        $this->app->call([new SecurityServiceProvider($this->app), 'boot']);
    }
}
