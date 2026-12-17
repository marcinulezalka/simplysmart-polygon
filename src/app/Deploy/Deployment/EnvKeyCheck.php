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

namespace Simplysmart\Polygon\Deploy\Deployment;

use Simplysmart\Polygon\Deploy\Console\Confirmation;
use Simplysmart\Polygon\Deploy\Console\Output;

/**
 * Sprawdza `APP_KEY` i `POLYGON_HMAC_KEY` w szablonach środowiska projektu (`<projekt>.env.local`,
 * `<projekt>.env.production`, oba opcjonalne — ProjectConfig::preproductionEnvSource(), productionEnvSource()).
 * Pusty albo brakujący klucz pyta osobno (dwa pytania na plik, który istnieje): bez terminala albo bez zgody
 * (domyślnie) plik zostaje bez zmian; ze zgodą dopisuje losowy klucz wprost do pliku, nigdy go nie wypisując.
 *
 * `APP_KEY` pusty w szablonie produkcji jest zwykle zamierzony — `remote.sh` wtedy zachowuje klucz już
 * działający na serwerze (inaczej unieważniłby jego sesje i zaszyfrowane dane), więc tu ostrzega przed
 * wygenerowaniem nowego, gdy serwer mógł już być wdrożony. `POLYGON_HMAC_KEY` pusty jest bezpiecznym stanem
 * domyślnym (HmacKey spada na APP_KEY) — ostrzega, bo polygon nie ma jeszcze komendy przeliczającej indeksy
 * ślepe, kody logowania w drodze i zaufane urządzenia, więc zmiana klucza na bazie z kontami jest nieodwracalna.
 */
final readonly class EnvKeyCheck
{
    private const string APP_KEY = 'APP_KEY';

    private const string HMAC_KEY = 'POLYGON_HMAC_KEY';

    public function __construct(
        private Confirmation $confirmation,
    ) {}

    public function run(ProjectConfig $project, Output $output): void
    {
        $this->checkFile($project->preproductionEnvSource(), ProjectConfig::PREPRODUCTION_ENV, false, $output);
        $this->checkFile($project->productionEnvSource(), ProjectConfig::PRODUCTION_ENV, true, $output);
    }

    private function checkFile(?string $file, string $label, bool $production, Output $output): void
    {
        if ($file === null) {
            return;
        }

        $values = EnvFile::read($file, $file);

        $this->checkKey(
            $file,
            $label,
            self::APP_KEY,
            $values,
            $output,
            $production
                ? 'zwykle zamierzone — serwer zachowuje swój własny działający klucz (remote.sh); wygeneruj nowy tylko, gdy ten serwer nigdy jeszcze nie był wdrożony, inaczej unieważnisz jego sesje i zaszyfrowane dane'
                : 'przed-produkcja wygeneruje go sama przy pierwszym wdrożeniu (remote.sh), jeśli zostanie pusty',
        );

        $this->checkKey(
            $file,
            $label,
            self::HMAC_KEY,
            $values,
            $output,
            'bezpieczny stan domyślny — HmacKey spada wtedy na APP_KEY; ustawienie osobnego klucza na bazie z kontami nieodwracalnie unieważni indeksy ślepe, kody logowania w drodze i zaufane urządzenia (polygon nie ma jeszcze komendy, która by je przeliczyła)',
        );
    }

    /**
     * @param  array<string, string>  $values
     */
    private function checkKey(string $file, string $label, string $key, array $values, Output $output, string $note): void
    {
        if (($values[$key] ?? '') !== '') {
            return;
        }

        $output->line("{$key} w szablonie {$label} jest pusty — {$note}.");

        if (! $this->confirmation->ask("Wygenerować nowy {$key} i dopisać do {$file}? [t/N] ")) {
            return;
        }

        $this->write($file, $key, $key === self::APP_KEY ? 'base64:' . base64_encode(random_bytes(32)) : base64_encode(random_bytes(32)));
        $output->line("{$key} zapisany w {$file}.");
    }

    private function write(string $file, string $key, string $value): void
    {
        $contents = (string) file_get_contents($file);
        $line = $key . '=' . $value;
        $pattern = '/^' . preg_quote($key, '/') . '=.*$/m';
        $replacement = str_replace(['\\', '$'], ['\\\\', '\\$'], $line);

        $contents = preg_match($pattern, $contents) === 1
            ? (string) preg_replace($pattern, $replacement, $contents)
            : rtrim($contents, "\n") . ($contents === '' ? '' : "\n") . $line . "\n";

        file_put_contents($file, $contents);
    }
}
