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

namespace Simplysmart\Polygon\Deploy\Checks;

namespace Simplysmart\Polygon\Deploy\Checks;

use Simplysmart\Polygon\Deploy\Console\CommandLine;
use Simplysmart\Polygon\Deploy\Console\ExitCode;
use Simplysmart\Polygon\Deploy\Console\Output;
use Simplysmart\Polygon\Deploy\Deployment\DeployException;
use Simplysmart\Polygon\Deploy\Deployment\ProjectConfig;
use Simplysmart\Polygon\Deploy\Process\ProcessException;
use Simplysmart\Polygon\Deploy\Process\ProcessRunner;

/**
 * Polecenie `vendor/bin/package-check [<projekt>] [--changed]` (`composer check:packages` i krok `composer deploy`
 * projektu): bramki paczek simplysmart, każda paczka osobno — jej `composer check` i jej testy integracyjne
 * uruchomione z katalogu projektu, tak jak paczka je określa (InstalledPackages, `extra.simplysmart.deploy`). Z projektem
 * sprawdza paczki z `DEPLOY_PACKAGES` jego konfiguracji wdrożenia, a bez niej paczkę `simplysmart/<projekt>` — z paczkami,
 * z których korzystają (InstalledPackages::forProject()), więc wdrożenie jednej paczki nie uruchamia testów innej; bez
 * projektu albo gdy projekt nie ma swojej paczki — wszystkie paczki.
 *
 * Z `--changed` (wdrożenie) pomija paczkę, której bramki przeszły już dla jej bieżącego commitu (CheckedPackages),
 * o ile nie sprawdza żadnej paczki, od której ona zależy — zmiana zależności sprawdza też paczki, które jej używają.
 * Inne opcje (np. `--with-push` z deploy) są pomijane. Pierwsza nieudana bramka zatrzymuje polecenie z jej kodem wyjścia.
 */
final readonly class PackageCheckCommand
{
    /** Domyślny katalog testów integracyjnych paczki (uruchamianych z katalogu projektu). */
    public const string INTEGRATION_TESTS = InstalledPackages::INTEGRATION_TESTS;

    /** Tylko paczki zmienione od ostatnich udanych bramek (CheckedPackages). */
    public const string CHANGED = '--changed';

    private const string OPTION_PREFIX = '-';

    /**
     * @param  string  $php  Interpreter PHP do `artisan test`.
     */
    public function __construct(
        private ProcessRunner $processes,
        private string $php = PHP_BINARY,
    ) {}

    /**
     * @param  list<string>  $arguments
     */
    public function run(array $arguments, string $workingDirectory, Output $output): int
    {
        $root = $workingDirectory;
        $project = null;
        $changedOnly = false;

        foreach ($arguments as $argument) {
            if (str_starts_with($argument, CommandLine::ROOT_OPTION)) {
                $root = substr($argument, strlen(CommandLine::ROOT_OPTION));
            } elseif ($argument === self::CHANGED) {
                $changedOnly = true;
            } elseif ($project === null && ! str_starts_with($argument, self::OPTION_PREFIX)) {
                $project = $argument;
            }
        }

        $installed = InstalledPackages::in($root);
        $roots = $project === null ? [] : self::configuredPackages($root, $project);
        $packages = $installed->forProject($project, $roots);

        if ($roots !== []) {
            $output->line("==> Projekt {$project}: paczki z " . ProjectConfig::PACKAGES . ' — ' . implode(', ', $roots));
        } elseif ($project !== null && ! $installed->has($project)) {
            $output->line("==> Projekt {$project} nie ma paczki " . InstalledPackages::VENDOR_PREFIX . "{$project} — sprawdzam wszystkie paczki");
        }

        if ($packages === []) {
            $output->line('==> Brak paczek w ' . InstalledPackages::DIRECTORY);

            return ExitCode::SUCCESS;
        }

        try {
            return $this->check($installed, $packages, $root, $changedOnly ? CheckedPackages::in($root, $this->processes) : null, $output);
        } catch (ProcessException $exception) {
            $output->error($exception->getMessage());

            return ExitCode::FAILURE;
        }
    }

    /**
     * Paczki projektu z jego konfiguracji wdrożenia (`DEPLOY_PACKAGES`); bez konfiguracji — brak.
     *
     * @return list<string>
     */
    private static function configuredPackages(string $root, string $project): array
    {
        try {
            return ProjectConfig::load("{$root}/" . ProjectConfig::DIRECTORY, $project)->packages;
        } catch (DeployException) {
            return [];
        }
    }

    /**
     * @param  list<string>  $packages
     */
    private function check(InstalledPackages $installed, array $packages, string $root, ?CheckedPackages $checked, Output $output): int
    {
        $tested = [];

        foreach ($packages as $package) {
            $name = InstalledPackages::VENDOR_PREFIX . $package;
            $directory = InstalledPackages::DIRECTORY . "/{$package}";
            $revision = $checked?->revision("{$root}/{$directory}");
            $changedDependencies = array_values(array_intersect($installed->requires($package), $tested));

            if ($checked !== null && $changedDependencies === [] && $checked->passed($package, $revision)) {
                $output->line("==> {$name}: bez zmian od ostatnich bramek (" . substr((string) $revision, 0, 7) . ') — pomijam');

                continue;
            }

            $tested[] = $package;

            if ($installed->hasCheck($package)) {
                $output->line("==> {$name}: composer " . InstalledPackages::CHECK_SCRIPT);
                $exitCode = $this->processes->run(['composer', "--working-dir={$root}/{$directory}", InstalledPackages::CHECK_SCRIPT]);

                if ($exitCode !== ExitCode::SUCCESS) {
                    $output->error("Bramki paczki {$name} nie przeszły (kod {$exitCode}).");

                    return $exitCode;
                }
            }

            foreach ($installed->tests($package) as $tests) {
                if (! file_exists("{$root}/{$directory}/{$tests}")) {
                    continue;
                }

                $output->line("==> {$name}: testy integracyjne {$tests}");
                $exitCode = $this->processes->run([$this->php, 'artisan', 'test', '--compact', "{$directory}/{$tests}"], null, $root);

                if ($exitCode !== ExitCode::SUCCESS) {
                    $output->error("Testy integracyjne paczki {$name} nie przeszły (kod {$exitCode}).");

                    return $exitCode;
                }
            }

            $checked?->record($package, $revision);
        }

        return ExitCode::SUCCESS;
    }
}
