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

use Simplysmart\Polygon\Deploy\Console\CommandLine;
use Simplysmart\Polygon\Deploy\Console\ExitCode;
use Simplysmart\Polygon\Deploy\Console\Output;
use Simplysmart\Polygon\Deploy\Process\ProcessException;
use Simplysmart\Polygon\Deploy\Process\ProcessRunner;

/**
 * Polecenie `vendor/bin/package-check [<projekt>]` (`composer check:packages` i krok `composer deploy` projektu): bramki
 * paczek simplysmart, każda paczka osobno — jej `composer check` (gdy go definiuje) i jej testy integracyjne
 * (`tests/Integration`) uruchomione z katalogu projektu. Z projektem sprawdza paczkę `simplysmart/<projekt>` i paczki,
 * z których korzysta (InstalledPackages::forProject()), więc wdrożenie jednej paczki nie uruchamia testów innej;
 * bez projektu albo gdy projekt nie ma swojej paczki — wszystkie paczki. Inne opcje (np. `--with-push` z deploy) są
 * pomijane. Pierwsza nieudana bramka zatrzymuje polecenie z jej kodem wyjścia.
 */
final readonly class PackageCheckCommand
{
    /** Katalog testów integracyjnych paczki (uruchamianych z katalogu projektu). */
    public const string INTEGRATION_TESTS = 'tests/Integration';

    private const string OPTION_PREFIX = '-';

    /**
     * @param  string  $php  Interpreter PHP do `artisan test`.
     */
    public function __construct(
        private ProcessRunner $processes,
        private string $php = PHP_BINARY,
    ) {}

    /**
     * @param  list<string>  $arguments  Argumenty bez nazwy skryptu: opcjonalny projekt, `--root=<katalog>`.
     * @param  string  $workingDirectory  Domyślny katalog projektu.
     * @return int Kod wyjścia: ExitCode::SUCCESS, ExitCode::FAILURE albo kod bramki, która się nie powiodła.
     */
    public function run(array $arguments, string $workingDirectory, Output $output): int
    {
        $root = $workingDirectory;
        $project = null;

        foreach ($arguments as $argument) {
            if (str_starts_with($argument, CommandLine::ROOT_OPTION)) {
                $root = substr($argument, strlen(CommandLine::ROOT_OPTION));
            } elseif ($project === null && ! str_starts_with($argument, self::OPTION_PREFIX)) {
                $project = $argument;
            }
        }

        $installed = InstalledPackages::in($root);
        $packages = $installed->forProject($project);

        if ($project !== null && ! $installed->has($project)) {
            $output->line("==> Projekt {$project} nie ma paczki " . InstalledPackages::VENDOR_PREFIX . "{$project} — sprawdzam wszystkie paczki");
        }

        if ($packages === []) {
            $output->line('==> Brak paczek w ' . InstalledPackages::DIRECTORY);

            return ExitCode::SUCCESS;
        }

        try {
            return $this->check($installed, $packages, $root, $output);
        } catch (ProcessException $exception) {
            $output->error($exception->getMessage());

            return ExitCode::FAILURE;
        }
    }

    /**
     * Bramki kolejnych paczek; pierwsza nieudana kończy sprawdzanie.
     *
     * @param  list<string>  $packages
     *
     * @throws ProcessException
     */
    private function check(InstalledPackages $installed, array $packages, string $root, Output $output): int
    {
        foreach ($packages as $package) {
            $name = InstalledPackages::VENDOR_PREFIX . $package;
            $directory = InstalledPackages::DIRECTORY . "/{$package}";

            if ($installed->hasCheck($package)) {
                $output->line("==> {$name}: composer " . InstalledPackages::CHECK_SCRIPT);
                $exitCode = $this->processes->run(['composer', "--working-dir={$root}/{$directory}", InstalledPackages::CHECK_SCRIPT]);

                if ($exitCode !== ExitCode::SUCCESS) {
                    $output->error("Bramki paczki {$name} nie przeszły (kod {$exitCode}).");

                    return $exitCode;
                }
            }

            if (is_dir("{$root}/{$directory}/" . self::INTEGRATION_TESTS)) {
                $output->line("==> {$name}: testy integracyjne");
                $exitCode = $this->processes->run([$this->php, 'artisan', 'test', '--compact', "{$directory}/" . self::INTEGRATION_TESTS], null, $root);

                if ($exitCode !== ExitCode::SUCCESS) {
                    $output->error("Testy integracyjne paczki {$name} nie przeszły (kod {$exitCode}).");

                    return $exitCode;
                }
            }
        }

        return ExitCode::SUCCESS;
    }
}
