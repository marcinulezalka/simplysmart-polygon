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

namespace Simplysmart\Polygon\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Database\ConnectionInterface;
use Simplysmart\Polygon\Install\InstallFileParser;
use Simplysmart\Polygon\Install\InstallFiles;
use Simplysmart\Polygon\Install\InvalidInstallFile;
use Simplysmart\Polygon\Install\ZoneInstall;
use Simplysmart\Polygon\Install\ZoneInstallMerger;
use Simplysmart\Polygon\Permissions\ZonePermissionSync;

/**
 * Uprawnienia i role stref według plików instalacji (`polygon:permissions:sync [--zone=] [--prune] [--force]`,
 * Permissions\ZonePermissionSync): najpierw waliduje wszystkie pliki, więc błędny plik nie zapisuje niczego. Bez kont,
 * organizacji i grafików (to robi `polygon:install`). Wpisy spoza plików tylko raportuje; `--prune` usuwa je miękko
 * (z potwierdzeniem, na produkcji zamiast pytania wymaga `--force`).
 */
final class SyncPermissionsCommand extends Command
{
    protected $signature = 'polygon:permissions:sync
        {--zone= : Tylko ta strefa}
        {--prune : Usuń uprawnienia i role strefy, których nie ma w plikach}
        {--force : Pozwól na --prune na produkcji bez pytania}';

    protected $description = 'Zapisuje uprawnienia i role stref z plików instalacji';

    public function handle(InstallFiles $files, InstallFileParser $parser, ZoneInstallMerger $merger, ZonePermissionSync $sync, ConnectionInterface $db): int
    {
        try {
            $zones = $merger->merge(array_map($parser->parse(...), $files->all()));
        } catch (InvalidInstallFile $exception) {
            $this->error($exception->getMessage());

            return self::FAILURE;
        }

        $only = $this->option('zone');
        $zones = array_values(array_filter($zones, static fn(ZoneInstall $zone): bool => ! is_string($only) || $only === '' || $zone->zone === $only));

        if ($zones === []) {
            $this->error('Brak plików instalacji dla wybranej strefy.');

            return self::FAILURE;
        }

        $prune = $this->option('prune') === true;

        if ($prune && ! $this->confirmPrune()) {
            return self::FAILURE;
        }

        $reports = $db->transaction(static fn(): array => array_map(static fn(ZoneInstall $zone) => $sync->sync($zone, $prune), $zones));

        foreach ($reports as $report) {
            $this->info("{$report->zone}: nowe " . count($report->created) . ', przywrócone ' . count($report->restored) . ', spoza plików ' . count($report->stale));

            foreach ([...$report->created, ...$report->restored] as $entry) {
                $this->line("  {$entry}");
            }

            foreach ($report->stale as $entry) {
                $this->warn($prune ? "  usunięte: {$entry}" : "  spoza plików: {$entry} (usuń przez --prune)");
            }
        }

        return self::SUCCESS;
    }

    private function confirmPrune(): bool
    {
        if ($this->option('force') === true) {
            return true;
        }

        if ($this->laravel->environment('production') === true) {
            $this->error('Na produkcji --prune wymaga --force.');

            return false;
        }

        return $this->confirm('Usunąć uprawnienia i role, których nie ma w plikach?');
    }
}
