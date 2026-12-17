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
use Illuminate\Foundation\Application;

/**
 * Zapisuje nowy POLYGON_HMAC_KEY prosto do pliku `.env` środowiska (klucza nie wypisuje). Bez niego HmacKey spada
 * na APP_KEY (docs/strefy.md → „Bezpieczeństwo żądań”). W przeciwieństwie do board:vault:key — zmiana istniejącego
 * klucza na bazie z kontami unieważnia bezpowrotnie indeksy ślepe (e-mail, PESEL), kody logowania w drodze i tokeny
 * zaufanych urządzeń: polygon nie ma jeszcze komendy, która by je przeliczyła.
 */
final class GenerateHmacKeyCommand extends Command
{
    private const string KEY = 'POLYGON_HMAC_KEY';

    protected $signature = 'polygon:security:hmac-key {--force : Zastąp istniejący klucz (nieodwracalne — unieważnia indeksy ślepe, kody logowania i zaufane urządzenia)}';

    protected $description = 'Zapisuje nowy POLYGON_HMAC_KEY w pliku .env bez wypisywania go';

    public function handle(Application $app): int
    {
        $path = $app->environmentFilePath();
        $contents = is_file($path) ? (string) file_get_contents($path) : '';
        $hasKey = preg_match('/^' . self::KEY . '=.+$/m', $contents) === 1;

        if ($hasKey && ! $this->option('force')) {
            $this->components->error('POLYGON_HMAC_KEY już jest; zmiana bez komendy przeliczającej indeksy unieważni je bezpowrotnie — użyj --force tylko świadomie.');

            return self::FAILURE;
        }

        $line = self::KEY . '=' . base64_encode(random_bytes(32));
        $contents = preg_match('/^' . self::KEY . '=.*$/m', $contents) === 1
            ? (string) preg_replace('/^' . self::KEY . '=.*$/m', str_replace(['\\', '$'], ['\\\\', '\\$'], $line), $contents)
            : rtrim($contents, "\n") . ($contents === '' ? '' : "\n") . $line . "\n";

        file_put_contents($path, $contents);
        $this->components->info($hasKey ? 'Nowy POLYGON_HMAC_KEY zapisany — stare indeksy ślepe, kody logowania w drodze i zaufane urządzenia przestały działać.' : 'POLYGON_HMAC_KEY zapisany w .env.');

        return self::SUCCESS;
    }
}
