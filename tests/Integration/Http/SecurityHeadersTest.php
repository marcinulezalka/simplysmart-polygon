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

namespace Simplysmart\Polygon\Tests\Integration\Http;

use Illuminate\Support\Facades\Route;
use Simplysmart\Polygon\Http\Middleware\AddSecurityHeaders;
use Tests\TestCase;

/**
 * Nagłówki bezpieczeństwa każdej odpowiedzi (Http\Middleware\AddSecurityHeaders, globalne): ramki tylko z tej samej
 * witryny, nosniff, Referrer-Policy, Permissions-Policy, HSTS tylko po HTTPS poza środowiskiem local, bez nadpisywania
 * nagłówka ustawionego przez odpowiedź.
 */
class SecurityHeadersTest extends TestCase
{
    private const string PAGE = '/_security-headers';

    private const string FRAMED_PAGE = '/_security-headers-framed';

    protected function setUp(): void
    {
        parent::setUp();
        Route::get(self::PAGE, static fn(): string => 'ok');
        Route::get(self::FRAMED_PAGE, static fn() => response('ok')->header('X-Frame-Options', 'DENY'));
    }

    public function test_every_response_gets_the_security_headers_and_no_hsts_over_http(): void
    {
        $response = $this->get('http://localhost' . self::PAGE)->assertOk();

        foreach (AddSecurityHeaders::HEADERS as $name => $value) {
            $response->assertHeader($name, $value);
        }

        $response->assertHeaderMissing(AddSecurityHeaders::HSTS);
    }

    public function test_https_responses_get_hsts(): void
    {
        $this->get('https://localhost' . self::PAGE)->assertOk()->assertHeader(AddSecurityHeaders::HSTS, AddSecurityHeaders::HSTS_VALUE);
    }

    public function test_the_local_environment_gets_no_hsts(): void
    {
        $this->app->detectEnvironment(static fn(): string => AddSecurityHeaders::LOCAL_ENVIRONMENT);

        $this->get('https://localhost' . self::PAGE)->assertOk()->assertHeaderMissing(AddSecurityHeaders::HSTS);
    }

    public function test_a_header_set_by_the_response_is_kept(): void
    {
        $this->get(self::FRAMED_PAGE)->assertOk()->assertHeader('X-Frame-Options', 'DENY')->assertHeader('Referrer-Policy', 'same-origin');
    }
}
