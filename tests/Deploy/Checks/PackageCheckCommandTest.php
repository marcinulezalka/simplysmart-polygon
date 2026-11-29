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

namespace Simplysmart\Polygon\Tests\Deploy\Checks;

use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Simplysmart\Polygon\Deploy\Checks\PackageCheckCommand;
use Simplysmart\Polygon\Deploy\Console\ExitCode;
use Simplysmart\Polygon\Tests\Deploy\Support\FakeProcessRunner;
use Simplysmart\Polygon\Tests\Deploy\Support\OutputBuffer;

/**
 * Bramki paczek projektu (vendor/bin/package-check) — paczki w katalogu tymczasowym: `core` (check i testy
 * integracyjne), `app` zależna od `core` (check i testy), `other` (tylko testy); composer i artisan to atrapa.
 */
final class PackageCheckCommandTest extends TestCase
{
    private string $root;

    private FakeProcessRunner $processes;

    protected function setUp(): void
    {
        $this->root = sys_get_temp_dir() . '/package-check-' . bin2hex(random_bytes(4));
        $this->package('core', [], check: true);
        $this->package('app', ['simplysmart/core' => '@dev', 'acme/library' => '^1.0'], check: true);
        $this->package('other', [], check: false);
        $this->processes = new FakeProcessRunner();
    }

    protected function tearDown(): void
    {
        exec('rm -rf ' . escapeshellarg($this->root));
    }

    #[Test]
    public function a_project_checks_its_package_and_its_dependencies_but_not_other_packages(): void
    {
        [$exitCode] = $this->runCommand(['app', '--with-push']);

        $this->assertSame(ExitCode::SUCCESS, $exitCode);
        $this->assertSame([
            ['composer', "--working-dir={$this->root}/vendor/simplysmart/core", 'check'],
            ['php', 'artisan', 'test', '--compact', 'vendor/simplysmart/core/tests/Integration'],
            ['composer', "--working-dir={$this->root}/vendor/simplysmart/app", 'check'],
            ['php', 'artisan', 'test', '--compact', 'vendor/simplysmart/app/tests/Integration'],
        ], $this->processes->commands());
        $this->assertSame($this->root, $this->processes->runs[1]['directory']);
    }

    #[Test]
    public function a_dependency_project_does_not_check_the_packages_that_use_it(): void
    {
        $this->runCommand(['core']);

        $this->assertSame([
            ['composer', "--working-dir={$this->root}/vendor/simplysmart/core", 'check'],
            ['php', 'artisan', 'test', '--compact', 'vendor/simplysmart/core/tests/Integration'],
        ], $this->processes->commands());
    }

    #[Test]
    public function without_a_project_package_every_package_is_checked_separately_in_dependency_order(): void
    {
        [$exitCode, $output] = $this->runCommand(['site']);

        $this->assertSame(ExitCode::SUCCESS, $exitCode);
        $this->assertStringContainsString('Projekt site nie ma paczki simplysmart/site', $output->stdout());
        $this->assertSame([
            "--working-dir={$this->root}/vendor/simplysmart/core",
            'vendor/simplysmart/core/tests/Integration',
            "--working-dir={$this->root}/vendor/simplysmart/app",
            'vendor/simplysmart/app/tests/Integration',
            'vendor/simplysmart/other/tests/Integration',
        ], array_map(static fn(array $command): string => $command[1] === 'artisan' ? $command[4] : $command[1], $this->processes->commands()));
    }

    #[Test]
    public function the_first_failing_gate_stops_with_its_exit_code_and_names_the_package(): void
    {
        $this->processes->exitCodes = ['php' => 2];

        [$exitCode, $output] = $this->runCommand(['app']);

        $this->assertSame(2, $exitCode);
        $this->assertCount(2, $this->processes->runs);
        $this->assertStringContainsString('Testy integracyjne paczki simplysmart/core nie przeszły (kod 2).', $output->stderr());
    }

    /**
     * @param  list<string>  $arguments
     * @return array{int, OutputBuffer}
     */
    private function runCommand(array $arguments): array
    {
        $buffer = new OutputBuffer();
        $exitCode = (new PackageCheckCommand($this->processes, 'php'))->run([...$arguments, "--root={$this->root}"], sys_get_temp_dir(), $buffer->output);

        return [$exitCode, $buffer];
    }

    /**
     * @param  array<string, string>  $require
     */
    private function package(string $name, array $require, bool $check): void
    {
        $directory = "{$this->root}/vendor/simplysmart/{$name}";
        mkdir("{$directory}/tests/Integration", recursive: true);
        file_put_contents("{$directory}/composer.json", (string) json_encode([
            'name' => "simplysmart/{$name}",
            'require' => ['php' => '^8.4', ...$require],
            'scripts' => $check ? ['check' => ['@lint', '@test']] : (object) [],
        ]));
    }
}
