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

namespace Simplysmart\Polygon\Tests\Deploy\Deployment;

use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Simplysmart\Polygon\Deploy\Deployment\EnvKeyCheck;
use Simplysmart\Polygon\Deploy\Deployment\ProjectConfig;
use Simplysmart\Polygon\Tests\Deploy\Support\FakeConfirmation;
use Simplysmart\Polygon\Tests\Deploy\Support\OutputBuffer;

/**
 * `APP_KEY` i `POLYGON_HMAC_KEY` puste w szablonie środowiska (`.env.local`, `.env.production`) — EnvKeyCheck pyta
 * osobno o każdy, w każdym istniejącym pliku, i bez zgody nic nie zmienia.
 */
final class EnvKeyCheckTest extends TestCase
{
    private string $directory;

    protected function setUp(): void
    {
        $this->directory = sys_get_temp_dir() . '/env-key-check-' . bin2hex(random_bytes(4));

        mkdir($this->directory, recursive: true);
    }

    protected function tearDown(): void
    {
        exec('rm -rf ' . escapeshellarg($this->directory));
    }

    #[Test]
    public function it_asks_nothing_when_no_env_template_exists(): void
    {
        $confirmation = new FakeConfirmation();

        (new EnvKeyCheck($confirmation))->run($this->project(), (new OutputBuffer())->output);

        self::assertSame([], $confirmation->questions);
    }

    #[Test]
    public function it_asks_nothing_when_both_keys_are_already_set(): void
    {
        file_put_contents("{$this->directory}/shop.env.production", "APP_NAME=Shop\nAPP_KEY=base64:real\nPOLYGON_HMAC_KEY=real\n");

        $confirmation = new FakeConfirmation();

        (new EnvKeyCheck($confirmation))->run($this->project(), (new OutputBuffer())->output);

        self::assertSame([], $confirmation->questions);
        self::assertStringContainsString('APP_KEY=base64:real', (string) file_get_contents("{$this->directory}/shop.env.production"));
    }

    #[Test]
    public function it_asks_once_per_blank_key_and_leaves_the_file_unchanged_without_consent(): void
    {
        file_put_contents("{$this->directory}/shop.env.production", "APP_NAME=Shop\nAPP_KEY=\nPOLYGON_HMAC_KEY=\n");

        $confirmation = new FakeConfirmation();

        (new EnvKeyCheck($confirmation))->run($this->project(), (new OutputBuffer())->output);

        self::assertCount(2, $confirmation->questions);
        self::assertStringContainsString('Wygenerować nowy APP_KEY', $confirmation->questions[0]);
        self::assertStringContainsString('Wygenerować nowy POLYGON_HMAC_KEY', $confirmation->questions[1]);
        self::assertSame("APP_NAME=Shop\nAPP_KEY=\nPOLYGON_HMAC_KEY=\n", (string) file_get_contents("{$this->directory}/shop.env.production"));
    }

    #[Test]
    public function consent_writes_a_generated_key_without_the_other_one(): void
    {
        file_put_contents("{$this->directory}/shop.env.production", "APP_KEY=\nPOLYGON_HMAC_KEY=\n");

        $confirmation = new FakeConfirmation(answers: [true, false]);

        (new EnvKeyCheck($confirmation))->run($this->project(), (new OutputBuffer())->output);

        $contents = (string) file_get_contents("{$this->directory}/shop.env.production");

        self::assertMatchesRegularExpression('/^APP_KEY=base64:[A-Za-z0-9+\/]+=*$/m', $contents);
        self::assertMatchesRegularExpression('/^POLYGON_HMAC_KEY=$/m', $contents);
    }

    #[Test]
    public function it_checks_both_the_preproduction_and_the_production_template(): void
    {
        file_put_contents("{$this->directory}/shop.env.local", "APP_KEY=\n");
        file_put_contents("{$this->directory}/shop.env.production", "APP_KEY=\n");

        $confirmation = new FakeConfirmation();

        (new EnvKeyCheck($confirmation))->run($this->project(), (new OutputBuffer())->output);

        self::assertCount(4, $confirmation->questions);
    }

    private function project(): ProjectConfig
    {
        return new ProjectConfig(
            name: 'shop',
            preproductionPath: '/tmp/pp',
            preproductionPhp: 'php',
            preproductionComposer: null,
            ssh: 'shop@prod',
            path: '~/shop.pl',
            php: 'php84',
            remoteComposer: null,
            githubToken: null,
            directory: $this->directory,
        );
    }
}
