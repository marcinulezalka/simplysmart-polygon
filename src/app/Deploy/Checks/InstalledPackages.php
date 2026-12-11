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

/**
 * Paczki simplysmart zainstalowane w projekcie (`vendor/simplysmart/*`) z ich zależnościami simplysmart z `require`
 * i ustawieniami wdrożenia. Wskazuje paczki do sprawdzenia przy wdrożeniu projektu: paczkę projektu (albo paczki
 * wskazane w konfiguracji wdrożenia) i paczki, z których korzysta, w kolejności zależności (najpierw te, od których
 * inne zależą).
 *
 * Paczka określa swoje wdrożenie w `composer.json` → `extra.simplysmart.deploy` (wszystkie klucze opcjonalne):
 * - `check` (bool) — czy uruchamiać jej `composer check` (domyślnie: gdy skrypt `check` istnieje),
 * - `tests` (lista ścieżek względem paczki) — testy integracyjne uruchamiane z projektu (domyślnie `tests/Integration`,
 *   gdy katalog istnieje; `[]` — bez testów integracyjnych),
 * - `artisan` (lista poleceń artisana bez argumentów, np. `shop:catalog:publish`) — publikacje uruchamiane na serwerze
 *   po instalacji paczek (remote.sh), tylko dla paczek wdrażanego projektu.
 */
final readonly class InstalledPackages
{
    /** Katalog paczek simplysmart względem katalogu projektu. */
    public const string DIRECTORY = 'vendor/simplysmart';

    /** Przedrostek nazw paczek simplysmart w `require`. */
    public const string VENDOR_PREFIX = 'simplysmart/';

    /** Skrypt Composera z bramkami paczki (lint, analiza, testy jednostkowe). */
    public const string CHECK_SCRIPT = 'check';

    /** Domyślne testy integracyjne paczki (względem jej katalogu). */
    public const string INTEGRATION_TESTS = 'tests/Integration';

    /** Polecenie artisana dopuszczone w `extra.simplysmart.deploy.artisan` — sama nazwa, bez argumentów i znaków powłoki. */
    public const string ARTISAN_COMMAND = '/^[a-z][a-z0-9_-]*(:[a-z0-9_-]+)*$/';

    /**
     * @param  array<string, array{requires: list<string>, check: bool, tests: list<string>, artisan: list<string>}>  $packages
     *     Krótka nazwa paczki (`polygon`) => zależności simplysmart (krótkie nazwy), czy uruchamiać `check`, testy
     *     integracyjne (ścieżki względem paczki) i polecenia artisana po wdrożeniu.
     */
    public function __construct(
        private array $packages,
    ) {}

    /**
     * Paczki z `<katalog projektu>/vendor/simplysmart/*\/composer.json`; plik nieczytelny albo bez obiektu JSON
     * liczy się jako paczka bez zależności, bez `check` i z domyślnymi testami.
     */
    public static function in(string $root): self
    {
        $packages = [];

        foreach (glob("{$root}/" . self::DIRECTORY . '/*/composer.json') ?: [] as $file) {
            $manifest = json_decode((string) file_get_contents($file), true);
            $manifest = is_array($manifest) ? $manifest : [];
            $require = is_array($manifest['require'] ?? null) ? $manifest['require'] : [];
            $scripts = is_array($manifest['scripts'] ?? null) ? $manifest['scripts'] : [];
            $extra = is_array($manifest['extra'] ?? null) ? $manifest['extra'] : [];
            $simplysmart = is_array($extra['simplysmart'] ?? null) ? $extra['simplysmart'] : [];
            $deploy = is_array($simplysmart['deploy'] ?? null) ? $simplysmart['deploy'] : [];
            $requires = [];

            foreach (array_keys($require) as $dependency) {
                if (is_string($dependency) && str_starts_with($dependency, self::VENDOR_PREFIX)) {
                    $requires[] = substr($dependency, strlen(self::VENDOR_PREFIX));
                }
            }

            $hasCheck = array_key_exists(self::CHECK_SCRIPT, $scripts);
            $defaultTests = is_dir(dirname($file) . '/' . self::INTEGRATION_TESTS) ? [self::INTEGRATION_TESTS] : [];

            $packages[basename(dirname($file))] = [
                'requires' => $requires,
                'check' => $hasCheck && ($deploy['check'] ?? true) !== false,
                'tests' => array_key_exists('tests', $deploy) ? self::paths($deploy['tests']) : $defaultTests,
                'artisan' => array_values(array_filter(self::strings($deploy['artisan'] ?? []), static fn(string $command): bool => preg_match(self::ARTISAN_COMMAND, $command) === 1)),
            ];
        }

        ksort($packages);

        return new self($packages);
    }

    public function has(string $name): bool
    {
        return array_key_exists($name, $this->packages);
    }

    /**
     * Czy przy wdrożeniu uruchamiać `composer check` paczki.
     */
    public function hasCheck(string $name): bool
    {
        return $this->packages[$name]['check'] ?? false;
    }

    /**
     * Testy integracyjne paczki (ścieżki względem jej katalogu).
     *
     * @return list<string>
     */
    public function tests(string $name): array
    {
        return $this->packages[$name]['tests'] ?? [];
    }

    /**
     * Zależności simplysmart paczki (krótkie nazwy zainstalowanych paczek).
     *
     * @return list<string>
     */
    public function requires(string $name): array
    {
        return array_values(array_filter($this->packages[$name]['requires'] ?? [], $this->has(...)));
    }

    /**
     * Polecenia artisana do uruchomienia na serwerze po wdrożeniu paczek $packages, bez powtórzeń, w ich kolejności.
     *
     * @param  list<string>  $packages
     * @return list<string>
     */
    public function artisan(array $packages): array
    {
        $commands = [];

        foreach ($packages as $package) {
            $commands = [...$commands, ...($this->packages[$package]['artisan'] ?? [])];
        }

        return array_values(array_unique($commands));
    }

    /**
     * Paczki do sprawdzenia przy wdrożeniu projektu $project w kolejności zależności: $roots (paczki z konfiguracji
     * wdrożenia), a bez nich paczka `simplysmart/<projekt>` — z paczkami, z których korzystają; bez żadnej z nich
     * (albo bez projektu) — wszystkie paczki.
     *
     * @param  list<string>  $roots
     * @return list<string>
     */
    public function forProject(?string $project, array $roots = []): array
    {
        $roots = array_values(array_filter($roots, $this->has(...)));

        if ($roots === []) {
            $roots = $project !== null && $this->has($project) ? [$project] : array_keys($this->packages);
        }

        $ordered = [];
        $visited = [];

        foreach ($roots as $root) {
            $this->visit($root, $visited, $ordered);
        }

        return $ordered;
    }

    /**
     * @param  array<string, true>  $visited
     * @param  list<string>  $ordered
     */
    private function visit(string $name, array &$visited, array &$ordered): void
    {
        if (isset($visited[$name]) || ! $this->has($name)) {
            return;
        }

        $visited[$name] = true;

        foreach ($this->packages[$name]['requires'] as $dependency) {
            $this->visit($dependency, $visited, $ordered);
        }

        $ordered[] = $name;
    }

    /**
     * @return list<string>
     */
    private static function strings(mixed $values): array
    {
        return is_array($values) ? array_values(array_filter($values, is_string(...))) : [];
    }

    /**
     * Ścieżki testów względem paczki — bez ścieżek bezwzględnych i wyjścia poza katalog paczki.
     *
     * @return list<string>
     */
    private static function paths(mixed $values): array
    {
        return array_values(array_filter(
            array_map(static fn(string $path): string => trim($path, '/'), self::strings($values)),
            static fn(string $path): bool => $path !== '' && ! str_starts_with($path, '/') && ! in_array('..', explode('/', $path), true),
        ));
    }
}
