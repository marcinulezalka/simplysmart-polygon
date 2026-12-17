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

use Illuminate\Support\Facades\Artisan;
use Tests\TestCase;

/**
 * `polygon:security:hmac-key` zapisuje `POLYGON_HMAC_KEY` prosto do `.env`, bez wypisywania go, i nie nadpisuje
 * istniejącego klucza bez `--force` (zmiana na bazie z kontami unieważnia indeksy ślepe i polygon nie ma jeszcze
 * komendy, która by je przeliczyła).
 */
class HmacKeyCommandTest extends TestCase
{
    private string $dir;

    protected function setUp(): void
    {
        parent::setUp();

        $this->dir = sys_get_temp_dir() . '/polygon-hmac-key-' . bin2hex(random_bytes(6));

        mkdir($this->dir);

        $this->app->useEnvironmentPath($this->dir);
    }

    protected function tearDown(): void
    {
        $files = glob($this->dir . '/{,.}*', GLOB_BRACE);

        foreach ($files === false ? [] : $files as $file) {
            if (is_file($file)) {
                unlink($file);
            }
        }

        rmdir($this->dir);

        parent::tearDown();
    }

    public function test_it_writes_a_new_key_when_none_is_set(): void
    {
        file_put_contents($this->envFile(), "APP_NAME=Test\n");

        $exitCode = Artisan::call('polygon:security:hmac-key');

        self::assertSame(0, $exitCode);
        self::assertMatchesRegularExpression('/^POLYGON_HMAC_KEY=.+$/m', (string) file_get_contents($this->envFile()));
    }

    public function test_it_refuses_to_overwrite_an_existing_key_without_force(): void
    {
        file_put_contents($this->envFile(), "POLYGON_HMAC_KEY=existing\n");

        $exitCode = Artisan::call('polygon:security:hmac-key');

        self::assertSame(1, $exitCode);
        self::assertStringContainsString('POLYGON_HMAC_KEY=existing', (string) file_get_contents($this->envFile()));
    }

    public function test_force_replaces_the_existing_key(): void
    {
        file_put_contents($this->envFile(), "POLYGON_HMAC_KEY=existing\n");

        $exitCode = Artisan::call('polygon:security:hmac-key', ['--force' => true]);

        $contents = (string) file_get_contents($this->envFile());

        self::assertSame(0, $exitCode);
        self::assertStringNotContainsString('POLYGON_HMAC_KEY=existing', $contents);
        self::assertMatchesRegularExpression('/^POLYGON_HMAC_KEY=.+$/m', $contents);
    }

    private function envFile(): string
    {
        return $this->dir . '/.env';
    }
}
