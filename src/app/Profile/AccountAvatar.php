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

namespace Simplysmart\Polygon\Profile;

use Illuminate\Contracts\Config\Repository as Config;
use Illuminate\Contracts\Filesystem\Factory as FilesystemFactory;
use Illuminate\Contracts\Filesystem\Filesystem;
use Illuminate\Contracts\Routing\UrlGenerator;
use Illuminate\Http\UploadedFile;
use Illuminate\Routing\Router;
use InvalidArgumentException;
use Simplysmart\Polygon\Http\AccountRoutes;
use Simplysmart\Polygon\Models\ZoneAccount;
use Simplysmart\Polygon\Support\PolygonConfig;
use Simplysmart\Polygon\Zones\ZoneDefinition;

/**
 * Zdjęcie awatara konta: plik na dysku `polygon.zones.avatar_disk` (`accounts/<strefa>/<token konta>/avatar-<hash>.<ext>`,
 * poza katalogiem publicznym), ścieżka i typ w `json_attributes.avatar`. Typ z zawartości pliku, nie z nazwy; nowe
 * zdjęcie usuwa poprzednie. Podgląd tylko dla zalogowanego właściciela (trasa `account.avatar`, z wersją pliku w adresie).
 */
final readonly class AccountAvatar
{
    public const string ATTRIBUTE = 'avatar';

    /** Dozwolone rozszerzenia z typem MIME (ustalane z zawartości pliku). */
    public const array TYPES = ['png' => 'image/png', 'jpg' => 'image/jpeg', 'jpeg' => 'image/jpeg', 'webp' => 'image/webp'];

    /** Największy rozmiar zdjęcia w KB (reguła walidacji `max`). */
    public const int MAX_KILOBYTES = 2048;

    /** Parametr adresu podglądu z wersją zdjęcia (url()). */
    public const string VERSION_PARAMETER = 'v';

    private const string PATH = 'path';

    private const string MIME = 'mime';

    private const string DIRECTORY = 'accounts/%s/%s';

    public function __construct(
        private FilesystemFactory $filesystems,
        private Config $config,
        private UrlGenerator $urls,
        private Router $router,
    ) {}

    /**
     * Zapisuje zdjęcie i usuwa poprzednie.
     *
     * @throws InvalidArgumentException Gdy plik nie jest obrazem z TYPES albo nie da się go odczytać.
     */
    public function store(ZoneDefinition $zone, ZoneAccount $account, UploadedFile $file): void
    {
        $extension = strtolower((string) $file->guessExtension());
        $contents = $file->get();

        if (! isset(self::TYPES[$extension]) || ! is_string($contents) || $contents === '') {
            throw new InvalidArgumentException('The avatar must be a .' . implode('/.', array_keys(self::TYPES)) . ' image.');
        }

        $path = sprintf(self::DIRECTORY, $zone->name, $account->token) . '/avatar-' . substr(hash('xxh3', $contents), 0, 16) . ".{$extension}";
        $previous = $this->entry($account)[self::PATH] ?? null;

        $this->disk()->put($path, $contents);
        $account->putJsonAttributes([self::ATTRIBUTE => [self::PATH => $path, self::MIME => self::TYPES[$extension]]]);

        if ($previous !== null && $previous !== $path) {
            $this->disk()->delete($previous);
        }
    }

    public function remove(ZoneAccount $account): void
    {
        $previous = $this->entry($account)[self::PATH] ?? null;

        if ($previous === null) {
            return;
        }

        $account->putJsonAttributes([self::ATTRIBUTE => null]);
        $this->disk()->delete($previous);
    }

    public function has(ZoneAccount $account): bool
    {
        return $this->entry($account) !== [];
    }

    /**
     * Adres podglądu zdjęcia zalogowanego konta (z wersją pliku, więc przeglądarka nie pokaże starego) albo null, gdy
     * konto nie ma zdjęcia albo strefa nie ma profilu — wtedy awatar pokazuje inicjały.
     */
    public function url(ZoneDefinition $zone, ZoneAccount $account): ?string
    {
        $path = $this->entry($account)[self::PATH] ?? null;
        $route = $zone->routeName(AccountRoutes::AVATAR);

        if ($path === null || ! $this->router->has($route)) {
            return null;
        }

        return $this->urls->route($route, [self::VERSION_PARAMETER => substr(hash('xxh3', $path), 0, 8)]);
    }

    /**
     * Zdjęcie konta albo null, gdy go nie ustawiono (albo zniknęło z dysku).
     */
    public function file(ZoneAccount $account): ?AvatarFile
    {
        $entry = $this->entry($account);
        $contents = isset($entry[self::PATH]) ? $this->disk()->get($entry[self::PATH]) : null;

        return is_string($contents) && isset($entry[self::MIME]) ? new AvatarFile($contents, $entry[self::MIME]) : null;
    }

    /**
     * @return array{path?: string, mime?: string}
     */
    private function entry(ZoneAccount $account): array
    {
        $entry = $account->jsonAttribute(self::ATTRIBUTE);

        if (! is_array($entry) || ! is_string($entry[self::PATH] ?? null) || ! in_array($entry[self::MIME] ?? null, self::TYPES, true)) {
            return [];
        }

        return [self::PATH => $entry[self::PATH], self::MIME => $entry[self::MIME]];
    }

    private function disk(): Filesystem
    {
        $disk = $this->config->get(PolygonConfig::AVATAR_DISK);

        return $this->filesystems->disk(is_string($disk) && $disk !== '' ? $disk : null);
    }
}
