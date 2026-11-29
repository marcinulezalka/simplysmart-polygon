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
 * i informacją, czy definiują skrypt `composer check`. Wskazuje paczki do sprawdzenia przy wdrożeniu projektu:
 * paczkę projektu i paczki, z których korzysta, w kolejności zależności (najpierw te, od których inne zależą).
 */
final readonly class InstalledPackages
{
    /** Katalog paczek simplysmart względem katalogu projektu. */
    public const string DIRECTORY = 'vendor/simplysmart';

    /** Przedrostek nazw paczek simplysmart w `require`. */
    public const string VENDOR_PREFIX = 'simplysmart/';

    /** Skrypt Composera z bramkami paczki (lint, analiza, testy jednostkowe). */
    public const string CHECK_SCRIPT = 'check';

    /**
     * @param  array<string, array{requires: list<string>, check: bool}>  $packages  Krótka nazwa paczki (`polygon`) =>
     *                                                                              zależności simplysmart (krótkie nazwy) i czy ma skrypt `check`.
     */
    public function __construct(
        private array $packages,
    ) {}

    /**
     * Paczki z `<katalog projektu>/vendor/simplysmart/*\/composer.json`; plik nieczytelny albo bez obiektu JSON
     * liczy się jako paczka bez zależności i bez `check`.
     */
    public static function in(string $root): self
    {
        $packages = [];

        foreach (glob("{$root}/" . self::DIRECTORY . '/*/composer.json') ?: [] as $file) {
            $manifest = json_decode((string) file_get_contents($file), true);
            $manifest = is_array($manifest) ? $manifest : [];
            $require = is_array($manifest['require'] ?? null) ? $manifest['require'] : [];
            $scripts = is_array($manifest['scripts'] ?? null) ? $manifest['scripts'] : [];
            $requires = [];

            foreach (array_keys($require) as $dependency) {
                if (is_string($dependency) && str_starts_with($dependency, self::VENDOR_PREFIX)) {
                    $requires[] = substr($dependency, strlen(self::VENDOR_PREFIX));
                }
            }

            $packages[basename(dirname($file))] = ['requires' => $requires, 'check' => array_key_exists(self::CHECK_SCRIPT, $scripts)];
        }

        ksort($packages);

        return new self($packages);
    }

    /**
     * Czy paczka o krótkiej nazwie (`polygon`) jest zainstalowana.
     */
    public function has(string $name): bool
    {
        return array_key_exists($name, $this->packages);
    }

    /**
     * Czy paczka definiuje skrypt `composer check`.
     */
    public function hasCheck(string $name): bool
    {
        return $this->packages[$name]['check'] ?? false;
    }

    /**
     * Paczki do sprawdzenia dla projektu: paczka `simplysmart/<projekt>` i jej zainstalowane zależności simplysmart
     * (także pośrednie), w kolejności zależności. Bez projektu albo gdy projekt nie ma swojej paczki — wszystkie paczki.
     *
     * @return list<string> Krótkie nazwy paczek.
     */
    public function forProject(?string $project): array
    {
        $roots = $project !== null && $this->has($project) ? [$project] : array_keys($this->packages);
        $ordered = [];
        $visited = [];

        foreach ($roots as $root) {
            $this->visit($root, $visited, $ordered);
        }

        return $ordered;
    }

    /**
     * Dopisuje paczkę po jej zależnościach (przejście w głąb; paczka już odwiedzona — także w cyklu — albo
     * niezainstalowana jest pomijana).
     *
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
}
