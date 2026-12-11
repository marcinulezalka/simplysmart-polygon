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

use Simplysmart\Polygon\Deploy\Process\ProcessRunner;

/**
 * Rewizje paczek, których bramki przeszły w tym projekcie (`package-check --changed`, wywoływany przez `composer deploy`):
 * plik `infrastructure/deploy/package-check.json` (lokalny, poza repozytorium) — krótka nazwa paczki => commit (`git
 * rev-parse HEAD` katalogu paczki). Paczka bez repozytorium git albo z niezacommitowanymi zmianami nie ma rewizji, więc
 * zawsze jest sprawdzana i nie trafia do pliku.
 */
final class CheckedPackages
{
    /** Plik z rewizjami względem katalogu projektu. */
    public const string FILE = 'infrastructure/deploy/package-check.json';

    /**
     * @param  array<string, string>  $revisions
     */
    private function __construct(
        private readonly string $file,
        private array $revisions,
        private readonly ProcessRunner $processes,
    ) {}

    public static function in(string $root, ProcessRunner $processes): self
    {
        $file = "{$root}/" . self::FILE;
        $data = is_file($file) ? json_decode((string) file_get_contents($file), true) : [];
        $revisions = [];

        foreach (is_array($data) ? $data : [] as $package => $revision) {
            if (is_string($package) && is_string($revision)) {
                $revisions[$package] = $revision;
            }
        }

        return new self($file, $revisions, $processes);
    }

    /**
     * Bieżąca rewizja paczki w katalogu $directory albo null (bez git albo z niezacommitowanymi zmianami).
     */
    public function revision(string $directory): ?string
    {
        $head = $this->processes->capture(['git', '-C', $directory, 'rev-parse', 'HEAD']);
        $status = $this->processes->capture(['git', '-C', $directory, 'status', '--porcelain']);

        return $head === null || $head === '' || $status === null || $status !== '' ? null : $head;
    }

    /**
     * Czy bramki paczki przeszły już dla rewizji $revision.
     */
    public function passed(string $package, ?string $revision): bool
    {
        return $revision !== null && ($this->revisions[$package] ?? null) === $revision;
    }

    /**
     * Zapisuje rewizję paczki, której bramki właśnie przeszły (bez rewizji — nic).
     */
    public function record(string $package, ?string $revision): void
    {
        if ($revision === null) {
            return;
        }

        $this->revisions[$package] = $revision;
        ksort($this->revisions);
        $directory = dirname($this->file);

        if (is_dir($directory) || @mkdir($directory, 0o775, true)) {
            @file_put_contents($this->file, json_encode($this->revisions, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) . "\n");
        }
    }
}
