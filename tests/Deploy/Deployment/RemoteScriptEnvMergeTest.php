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

use PHPUnit\Framework\TestCase;
use RuntimeException;

/**
 * Fragment `remote.sh`, który scala `.env.production` w `.env`, uruchomiony jak prawdziwy bash (wyjątek od reguły
 * „testy bez prawdziwego gita i sieci” — ten fragment nie używa ani jednego, ani drugiego), żeby sprawdzić
 * zachowanie samego skryptu, a nie jego kopii w teście.
 *
 * Regresja: Laravel wczytuje `.env.<APP_ENV>` zamiast `.env`, gdy taki plik istnieje (`LoadEnvironmentVariables`),
 * jeśli `APP_ENV` jest już znany — co nie zachodzi przy pierwszym boocie procesu (jeszcze nic nie wczytane), ale
 * zachodzi przy drugim (`php artisan config:cache` boot'uje aplikację drugi raz w tym samym procesie). Skrypt
 * celowo zostawia `.env.production` z pustym `APP_KEY` (żeby nie unieważnić sesji serwera), więc ten drugi boot
 * czytał ten plik zamiast scalonego `.env` i kasował prawdziwy klucz w pamięci procesu — `config:cache` zapisywał
 * tak uszkodzoną konfigurację do cache'u, co dawało `MissingAppKeyException` na każdym kolejnym żądaniu.
 */
final class RemoteScriptEnvMergeTest extends TestCase
{
    private string $dir;

    protected function setUp(): void
    {
        $this->dir = sys_get_temp_dir() . '/remote-sh-env-merge-' . bin2hex(random_bytes(6));

        mkdir($this->dir);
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
    }

    public function test_it_fills_the_blank_app_key_in_the_template_with_the_merged_env_key(): void
    {
        file_put_contents($this->dir . '/.env', "APP_NAME=Shop\nAPP_KEY=base64:realkey\n");
        file_put_contents($this->dir . '/.env.production', "APP_NAME=Shop\nAPP_KEY=\nQUEUE_CONNECTION=database\n");

        $this->runEnvMergeBlock();

        self::assertStringContainsString('APP_KEY=base64:realkey', (string) file_get_contents($this->dir . '/.env'));
        self::assertStringContainsString('APP_KEY=base64:realkey', (string) file_get_contents($this->dir . '/.env.production'));
        self::assertStringContainsString('QUEUE_CONNECTION=database', (string) file_get_contents($this->dir . '/.env.production'));
    }

    public function test_it_leaves_a_template_that_already_provides_a_key_untouched(): void
    {
        file_put_contents($this->dir . '/.env', "APP_KEY=base64:realkey\n");
        file_put_contents($this->dir . '/.env.production', "APP_KEY=base64:templatekey\n");

        $this->runEnvMergeBlock();

        self::assertStringContainsString('APP_KEY=base64:templatekey', (string) file_get_contents($this->dir . '/.env'));
        self::assertStringContainsString('APP_KEY=base64:templatekey', (string) file_get_contents($this->dir . '/.env.production'));
    }

    private function runEnvMergeBlock(): void
    {
        $script = (string) file_get_contents(__DIR__ . '/../../../src/resources/deploy/remote.sh');

        $start = "rm -f .env.deploy\n";
        $end = "step \"Brak .env.production na serwerze — .env zostaje bez zmian\"\nfi\n";

        $from = strpos($script, $start);
        $to = strpos($script, $end);

        if ($from === false || $to === false) {
            throw new RuntimeException('Nie znaleziono fragmentu scalania .env w remote.sh — sprawdź markery testu po zmianach w skrypcie.');
        }

        $block = substr($script, $from, $to + strlen($end) - $from);

        $wrapper = "#!/usr/bin/env bash\nset -euo pipefail\ncd " . escapeshellarg($this->dir) . "\nkeep_env=\"\"\nstep() { :; }\n" . $block;

        $path = $this->dir . '/run.sh';
        file_put_contents($path, $wrapper);

        $output = [];
        $exitCode = 0;
        exec('bash ' . escapeshellarg($path) . ' 2>&1', $output, $exitCode);

        self::assertSame(0, $exitCode, implode("\n", $output));
    }
}
