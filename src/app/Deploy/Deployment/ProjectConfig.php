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

use Simplysmart\Polygon\Deploy\PrivatePackages\PackageNames;

/**
 * Konfiguracja wdrożenia projektu z `infrastructure/deploy/vendors/<projekt>/<projekt>.env` (katalog projektu),
 * `infrastructure/deploy/vendors/<projekt>.env` (układ płaski) albo `infrastructure/deploy/vendors/<katalog>/<projekt>.env`
 * (dowolny podkatalog — np. projekt po zmianie nazwy w dotychczasowym katalogu; tylko jeden) w repozytorium projektu
 * (pliki ignorowane przez git, bo zawierają sekrety). Kolejność: katalog projektu, układ płaski, inny podkatalog; plik
 * instalacji `<projekt>.json` leży obok znalezionego `.env`.
 *
 * Przed-produkcja to katalog projektu na tym komputerze (`PREPRODUCTION_PATH`, PHP i Composer do skryptu serwerowego),
 * produkcja to serwer SSH (`DEPLOY_SSH`, `DEPLOY_PATH`, `DEPLOY_PHP`, `REMOTE_COMPOSER`, `GITHUB_TOKEN`). Opcjonalne
 * `PREPRODUCTION_RELOAD` i `DEPLOY_RELOAD` to polecenia powłoki uruchamiane na końcu wdrożenia (np. przeładowanie PHP-FPM,
 * żeby opcache nie serwował starego kodu i starego cache tras).
 * Wzór: `src/resources/deploy/deploy-vendor.env.example` tej paczki.
 */
final readonly class ProjectConfig
{
    /** Katalog konfiguracji projektów względem katalogu repozytorium projektu. */
    public const string DIRECTORY = 'infrastructure/deploy/vendors';

    /** Wzór konfiguracji projektu (w paczce). */
    public const string EXAMPLE = __DIR__ . '/../../../resources/deploy/deploy-vendor.env.example';

    public const string PREPRODUCTION_PATH = 'PREPRODUCTION_PATH';

    public const string PREPRODUCTION_PHP = 'PREPRODUCTION_PHP';

    public const string PREPRODUCTION_COMPOSER = 'PREPRODUCTION_COMPOSER';

    public const string SSH = 'DEPLOY_SSH';

    public const string PATH = 'DEPLOY_PATH';

    public const string PHP = 'DEPLOY_PHP';

    public const string REMOTE_COMPOSER = 'REMOTE_COMPOSER';

    public const string GITHUB_TOKEN = 'GITHUB_TOKEN';

    /** Polecenie po wdrożeniu przed-produkcji (np. przeładowanie PHP-FPM). */
    public const string PREPRODUCTION_RELOAD = 'PREPRODUCTION_RELOAD';

    /** Polecenie po wdrożeniu produkcji na serwerze (np. przeładowanie PHP-FPM). */
    public const string RELOAD = 'DEPLOY_RELOAD';

    /**
     * Paczki projektu do bramek wdrożenia (package-check): krótkie albo pełne nazwy rozdzielone przecinkami lub spacjami,
     * np. `shop, board`; bez klucza — paczka `simplysmart/<projekt>`.
     */
    public const string PACKAGES = 'DEPLOY_PACKAGES';

    /**
     * Paczki projektu pominięte w tym wdrożeniu (manifest wdrożeniowy bez nich, więc serwer ich nie instaluje): krótkie
     * albo pełne nazwy rozdzielone przecinkami lub spacjami, np. `shop, board`; bez klucza — wszystkie paczki projektu.
     */
    public const string WITHOUT = 'DEPLOY_WITHOUT';

    /** Wzorzec środowiska przed-produkcji obok konfiguracji (`<projekt>.env.local`). */
    public const string PREPRODUCTION_ENV = '.env.local';

    /** Wzorzec środowiska produkcji obok konfiguracji (`<projekt>.env.production`). */
    public const string PRODUCTION_ENV = '.env.production';

    /** Domyślne PHP przed-produkcji. */
    public const string DEFAULT_PREPRODUCTION_PHP = 'php';

    /** Domyślne PHP produkcji — jedyne źródło tej wartości (remote.sh wymaga DEPLOY_PHP). */
    public const string DEFAULT_PRODUCTION_PHP = 'php84';

    private const array REQUIRED = [self::PREPRODUCTION_PATH, self::SSH, self::PATH];

    private const string EXTENSION = '.env';

    /** Plik instalacji projektu obok jego konfiguracji: `<projekt>.json` (docs/instalacja.md). */
    private const string INSTALL_EXTENSION = '.json';

    /** Plik instalacji na serwerze i w przed-produkcji, względem katalogu aplikacji (zawartość storage/app jest poza gitem). */
    private const string INSTALL_TARGET = 'storage/app/%s.install.json';

    /** Nazwa projektu: małe litery, cyfry, kropki, myślniki i podkreślenia — bez ścieżek. */
    private const string NAME = '/^[a-z0-9][a-z0-9._-]*$/';

    /**
     * @param  string  $name  Nazwa projektu (nazwa pliku bez `.env`).
     * @param  string  $preproductionPath  Bezwzględna ścieżka klonu projektu na tym komputerze.
     * @param  string  $preproductionPhp  Polecenie PHP 8.4+ przed-produkcji.
     * @param  string|null  $preproductionComposer  Plik Composera przed-produkcji; null — composer z PATH.
     * @param  string  $ssh  Konto SSH serwera produkcji (albo alias z ~/.ssh/config).
     * @param  string  $path  Katalog aplikacji na serwerze (`~/` oznacza katalog domowy).
     * @param  string  $php  Polecenie PHP 8.4+ na serwerze.
     * @param  string|null  $remoteComposer  Plik Composera na serwerze; null — ~/bin/composer.
     * @param  string|null  $githubToken  Token GitHub tylko do odczytu, zapisywany w Composerze serwera.
     * @param  string  $directory  Katalog, w którym leży `<projekt>.env` (katalog projektu albo katalog konfiguracji).
     * @param  string|null  $reload  Polecenie powłoki na serwerze po wdrożeniu (DEPLOY_RELOAD); null — brak.
     * @param  string|null  $preproductionReload  Polecenie po wdrożeniu przed-produkcji (PREPRODUCTION_RELOAD); null — brak.
     * @param  list<string>  $packages  Paczki projektu do bramek wdrożenia (DEPLOY_PACKAGES, krótkie nazwy); [] — `simplysmart/<projekt>`.
     * @param  list<string>  $without  Paczki pominięte we wdrożeniu (DEPLOY_WITHOUT, pełne nazwy); [] — żadna.
     */
    public function __construct(
        public string $name,
        public string $preproductionPath,
        public string $preproductionPhp,
        public ?string $preproductionComposer,
        public string $ssh,
        public string $path,
        public string $php,
        public ?string $remoteComposer,
        public ?string $githubToken,
        public string $directory,
        public ?string $reload = null,
        public ?string $preproductionReload = null,
        public array $packages = [],
        public array $without = [],
    ) {}

    /**
     * Wczytuje konfigurację projektu.
     *
     * @param  string  $directory  Katalog konfiguracji projektów (`<repozytorium>/` . DIRECTORY).
     * @param  string|null  $name  Nazwa wdrażanego projektu; null — nie podano.
     *
     * @throws DeployConfigException Gdy nazwa jest niepoprawna, plik ma błędną składnię albo PREPRODUCTION_PATH nie jest bezwzględna.
     * @throws MissingConfigException Gdy nie podano projektu, jego pliku nie ma albo brakuje wymaganych kluczy.
     */
    public static function load(string $directory, ?string $name): self
    {
        $example = self::example();

        if ($name === null) {
            throw MissingConfigException::noProject(self::available($directory), $example);
        }

        if (preg_match(self::NAME, $name) !== 1) {
            throw new DeployConfigException("Niepoprawna nazwa projektu: {$name}.");
        }

        $projectDirectory = self::projectDirectory($directory, $name);
        $file = "{$projectDirectory}/{$name}" . self::EXTENSION;

        if (! is_file($file)) {
            throw MissingConfigException::project($name, "{$directory}/{$name}/{$name}" . self::EXTENSION . ", {$directory}/{$name}" . self::EXTENSION . " ani {$directory}/*/{$name}" . self::EXTENSION, self::available($directory), $example);
        }

        $values = EnvFile::read($file, $file);
        $missing = array_values(array_filter(self::REQUIRED, fn(string $key): bool => ($values[$key] ?? '') === ''));

        if ($missing !== []) {
            throw MissingConfigException::keys($file, $missing, $example);
        }

        if (! str_starts_with($values[self::PREPRODUCTION_PATH], '/')) {
            throw new DeployConfigException("{$file}: " . self::PREPRODUCTION_PATH . ' musi być ścieżką bezwzględną.');
        }

        return new self(
            name: $name,
            preproductionPath: rtrim($values[self::PREPRODUCTION_PATH], '/'),
            preproductionPhp: self::optional($values, self::PREPRODUCTION_PHP) ?? self::DEFAULT_PREPRODUCTION_PHP,
            preproductionComposer: self::optional($values, self::PREPRODUCTION_COMPOSER),
            ssh: $values[self::SSH],
            path: $values[self::PATH],
            php: self::optional($values, self::PHP) ?? self::DEFAULT_PRODUCTION_PHP,
            remoteComposer: self::optional($values, self::REMOTE_COMPOSER),
            githubToken: self::optional($values, self::GITHUB_TOKEN),
            directory: $projectDirectory,
            reload: self::optional($values, self::RELOAD),
            preproductionReload: self::optional($values, self::PREPRODUCTION_RELOAD),
            packages: self::packages($values[self::PACKAGES] ?? ''),
            without: PackageNames::parse($values[self::WITHOUT] ?? ''),
        );
    }

    /**
     * Projekty z konfiguracją w katalogu konfiguracji (`<projekt>.env` w nim albo w dowolnym podkatalogu), posortowane, bez powtórzeń.
     *
     * @return list<string>
     */
    public static function available(string $directory): array
    {
        $flat = array_map(
            fn(string $file): string => basename($file, self::EXTENSION),
            glob("{$directory}/*" . self::EXTENSION) ?: [],
        );
        $nested = array_map(
            fn(string $file): string => basename($file, self::EXTENSION),
            glob("{$directory}/*/*" . self::EXTENSION) ?: [],
        );
        $names = array_values(array_unique([...$flat, ...$nested]));
        sort($names);

        return $names;
    }

    /**
     * Ścieżka wzoru konfiguracji w komunikatach (bez `..`, gdy plik istnieje).
     */
    public static function example(): string
    {
        return realpath(self::EXAMPLE) ?: self::EXAMPLE;
    }

    /**
     * Ścieżka pliku instalacji projektu obok jego `.env` (`<projekt>.json`), także gdy go nie ma — do opisu planu.
     */
    public function installFile(): string
    {
        return "{$this->directory}/{$this->name}" . self::INSTALL_EXTENSION;
    }

    /**
     * Plik instalacji projektu obok jego `.env` (`<projekt>.json`), jeśli istnieje.
     *
     * @return string|null Ścieżka pliku albo null, gdy projekt go nie ma.
     */
    public function installSource(): ?string
    {
        $file = $this->installFile();

        return is_file($file) ? $file : null;
    }

    /**
     * Ścieżka pliku instalacji w katalogu aplikacji (przed-produkcja i serwer), np. `storage/app/shop.install.json`.
     */
    public function installTarget(): string
    {
        return sprintf(self::INSTALL_TARGET, $this->name);
    }

    /**
     * Cel produkcji w formacie ssh: `konto:katalog`.
     */
    /**
     * Wzorzec środowiska przed-produkcji (`<projekt>.env.local` obok konfiguracji) albo null, gdy go nie ma — deploy
     * kopiuje go do przed-produkcji jako `.env.production`, a remote.sh z niego tworzy `.env`.
     */
    public function preproductionEnvSource(): ?string
    {
        $file = "{$this->directory}/{$this->name}" . self::PREPRODUCTION_ENV;

        return is_file($file) ? $file : null;
    }

    /**
     * Wzorzec środowiska produkcji (`<projekt>.env.production` obok konfiguracji) albo null, gdy go nie ma — deploy
     * wysyła go na serwer jako `.env.production`, a remote.sh z niego tworzy `.env`.
     */
    public function productionEnvSource(): ?string
    {
        $file = "{$this->directory}/{$this->name}" . self::PRODUCTION_ENV;

        return is_file($file) ? $file : null;
    }

    public function productionTarget(): string
    {
        return "{$this->ssh}:{$this->path}";
    }

    /**
     * Katalog z konfiguracją projektu: `<katalog>/<projekt>`, gdy leży w nim `<projekt>.env`, w przeciwnym razie `<katalog>`.
     *
     * @param  string  $directory  Katalog konfiguracji projektów.
     * @param  string  $name  Poprawna nazwa projektu.
     */
    /**
     * Katalog z `<projekt>.env`: katalog projektu, układ płaski, a potem jedyny inny podkatalog z tym plikiem; bez
     * trafienia — katalog konfiguracji (load() zgłasza brak pliku).
     *
     * @throws DeployConfigException Gdy `<projekt>.env` jest w kilku innych podkatalogach.
     */
    private static function projectDirectory(string $directory, string $name): string
    {
        $nested = "{$directory}/{$name}";

        if (is_file("{$nested}/{$name}" . self::EXTENSION)) {
            return $nested;
        }

        if (is_file("{$directory}/{$name}" . self::EXTENSION)) {
            return $directory;
        }

        $hosts = array_map(dirname(...), glob("{$directory}/*/{$name}" . self::EXTENSION) ?: []);

        if (count($hosts) > 1) {
            throw new DeployConfigException("Projekt {$name} ma konfigurację w kilku katalogach: " . implode(', ', $hosts) . '.');
        }

        return $hosts[0] ?? $directory;
    }

    /**
     * @return list<string> Krótkie nazwy paczek z `DEPLOY_PACKAGES`.
     */
    private static function packages(string $value): array
    {
        $names = preg_split('/[\s,]+/', $value, -1, PREG_SPLIT_NO_EMPTY) ?: [];

        return array_values(array_unique(array_map(static fn(string $name): string => str_starts_with($name, 'simplysmart/') ? substr($name, strlen('simplysmart/')) : $name, $names)));
    }

    /**
     * @param  array<string, string>  $values
     */
    private static function optional(array $values, string $key): ?string
    {
        $value = $values[$key] ?? '';

        return $value === '' ? null : $value;
    }
}
