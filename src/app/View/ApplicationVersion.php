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

namespace Simplysmart\Polygon\View;

use Illuminate\Contracts\Foundation\Application;

/**
 * Wersja aplikacji do pokazania w interfejsie (np. plakietka na stronie startowej): najnowsze wydanie z CHANGELOG.md
 * projektu, więc po `composer release` zmienia się sama, bez edycji widoków. Sama szuka pierwszego nagłówka wydania
 * w formacie Keep a Changelog (sekcje wydań idą od najnowszej, więc pierwszy numerowany nagłówek wystarczy) — bez
 * zależności od narzędzi release/deploy (`simplysmart/deploy`), których produkcja nigdy nie instaluje.
 */
final readonly class ApplicationVersion
{
    public const string CHANGELOG = 'CHANGELOG.md';

    /** Nagłówek wydania Keep a Changelog: „## [x.y.z]”, opcjonalnie z datą; pomija „## [Unreleased]”. */
    private const string RELEASE_HEADING_PATTERN = '/^## \[(\d+\.\d+\.\d+)\](?:\s|$)/m';

    public function __construct(
        private Application $app,
    ) {}

    /**
     * Najnowsza wydana wersja (np. „0.2.0”) albo null, gdy nie ma CHANGELOG.md lub żadnego wydania.
     */
    public function current(): ?string
    {
        $path = $this->app->basePath(self::CHANGELOG);
        $contents = is_file($path) ? file_get_contents($path) : false;

        return $contents === false ? null : self::latestRelease($contents);
    }

    /**
     * Pierwszy nagłówek wydania w treści CHANGELOG.md albo null, gdy nie ma żadnego.
     */
    public static function latestRelease(string $contents): ?string
    {
        return preg_match(self::RELEASE_HEADING_PATTERN, $contents, $matches) === 1 ? $matches[1] : null;
    }
}
