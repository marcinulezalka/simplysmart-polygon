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
use Simplysmart\Polygon\Deploy\Checks\CheckedPackages;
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

    #[Test]
    public function changed_only_skips_packages_whose_commit_already_passed_and_records_new_ones(): void
    {
        $this->processes->captures = [
            "{$this->root}/vendor/simplysmart/core rev-parse" => 'core-1',
            "{$this->root}/vendor/simplysmart/app rev-parse" => 'app-2',
        ];
        $this->recorded(['core' => 'core-1', 'app' => 'app-1']);

        [$exitCode, $output] = $this->runCommand(['app', '--changed']);

        $this->assertSame(ExitCode::SUCCESS, $exitCode);
        $this->assertStringContainsString('simplysmart/core: bez zmian od ostatnich bramek (core-1) — pomijam', $output->stdout());
        $this->assertSame([
            ['composer', "--working-dir={$this->root}/vendor/simplysmart/app", 'check'],
            ['php', 'artisan', 'test', '--compact', 'vendor/simplysmart/app/tests/Integration'],
        ], $this->processes->commands());
        $this->assertSame(['app' => 'app-2', 'core' => 'core-1'], $this->recordedRevisions());

        $this->processes->runs = [];
        $this->runCommand(['app', '--changed']);
        $this->assertSame([], $this->processes->runs);
    }

    #[Test]
    public function a_changed_dependency_checks_the_packages_that_use_it_and_uncommitted_ones_are_never_recorded(): void
    {
        $this->processes->captures = [
            "{$this->root}/vendor/simplysmart/core rev-parse" => 'core-2',
            "{$this->root}/vendor/simplysmart/app rev-parse" => 'app-1',
            "{$this->root}/vendor/simplysmart/core status" => ' M src/File.php',
        ];
        $this->recorded(['core' => 'core-1', 'app' => 'app-1']);

        $this->runCommand(['app', '--changed']);

        $this->assertCount(4, $this->processes->runs);
        $this->assertSame(['app' => 'app-1', 'core' => 'core-1'], $this->recordedRevisions());
    }

    #[Test]
    public function a_package_declares_its_deploy_tests_and_can_skip_its_check(): void
    {
        $this->package('app', ['simplysmart/core' => '@dev'], check: true, deploy: ['check' => false, 'tests' => ['tests/Integration/Landing', 'tests/Integration/Missing']]);
        mkdir("{$this->root}/vendor/simplysmart/app/tests/Integration/Landing");

        [, $output] = $this->runCommand(['app']);

        $this->assertSame([
            ['composer', "--working-dir={$this->root}/vendor/simplysmart/core", 'check'],
            ['php', 'artisan', 'test', '--compact', 'vendor/simplysmart/core/tests/Integration'],
            ['php', 'artisan', 'test', '--compact', 'vendor/simplysmart/app/tests/Integration/Landing'],
        ], $this->processes->commands());
        $this->assertStringContainsString('simplysmart/app: testy integracyjne tests/Integration/Landing', $output->stdout());
    }

    #[Test]
    public function a_project_without_its_own_package_checks_the_packages_from_its_deploy_config(): void
    {
        $vendors = "{$this->root}/infrastructure/deploy/vendors";
        mkdir($vendors, recursive: true);
        file_put_contents("{$vendors}/site.env", "PREPRODUCTION_PATH=/var/www/pp-site\nDEPLOY_SSH=site@prod\nDEPLOY_PATH=~/site\nDEPLOY_PACKAGES=simplysmart/other\n");

        [, $output] = $this->runCommand(['site']);

        $this->assertStringContainsString('Projekt site: paczki z DEPLOY_PACKAGES — other', $output->stdout());
        $this->assertSame([['php', 'artisan', 'test', '--compact', 'vendor/simplysmart/other/tests/Integration']], $this->processes->commands());
    }

    /**
     * @param  array<string, string>  $revisions
     */
    private function recorded(array $revisions): void
    {
        mkdir("{$this->root}/infrastructure/deploy", recursive: true);
        file_put_contents("{$this->root}/" . CheckedPackages::FILE, (string) json_encode($revisions));
    }

    /**
     * @return mixed
     */
    private function recordedRevisions(): mixed
    {
        return json_decode((string) file_get_contents("{$this->root}/" . CheckedPackages::FILE), true);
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
     * @param  array<string, mixed>  $deploy  Ustawienia `extra.simplysmart.deploy`.
     */
    private function package(string $name, array $require, bool $check, array $deploy = []): void
    {
        $directory = "{$this->root}/vendor/simplysmart/{$name}";

        if (! is_dir("{$directory}/tests/Integration")) {
            mkdir("{$directory}/tests/Integration", recursive: true);
        }

        file_put_contents("{$directory}/composer.json", (string) json_encode([
            'name' => "simplysmart/{$name}",
            'require' => ['php' => '^8.4', ...$require],
            'scripts' => $check ? ['check' => ['@lint', '@test']] : (object) [],
            'extra' => ['simplysmart' => ['deploy' => (object) $deploy]],
        ]));
    }
}
