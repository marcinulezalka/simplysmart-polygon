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

use Illuminate\Contracts\Routing\UrlGenerator;
use Illuminate\Http\UploadedFile;
use Illuminate\Routing\Router;
use InvalidArgumentException;
use Simplysmart\Polygon\Files\ImageFile;
use Simplysmart\Polygon\Files\PrivateImages;
use Simplysmart\Polygon\Http\AccountRoutes;
use Simplysmart\Polygon\Models\ZoneAccount;
use Simplysmart\Polygon\Support\PolygonConfig;
use Simplysmart\Polygon\Zones\ZoneDefinition;

/**
 * Zdjęcie awatara konta (Files\PrivateImages): plik na dysku `polygon.zones.avatar_disk` w `accounts/<strefa>/<token konta>/`,
 * ścieżka i typ w `json_attributes.avatar`. Podgląd tylko dla zalogowanego właściciela (trasa `account.avatar`, z wersją
 * pliku w adresie).
 */
final readonly class AccountAvatar
{
    public const string ATTRIBUTE = 'avatar';

    /** Dozwolone rozszerzenia przesyłanego pliku (reguła walidacji `mimes`). */
    public const array EXTENSIONS = ['png', 'jpg', 'jpeg', 'webp'];

    /** Największy rozmiar zdjęcia w KB (reguła walidacji `max`). */
    public const int MAX_KILOBYTES = 2048;

    /** Parametr adresu podglądu z wersją zdjęcia (url()). */
    public const string VERSION_PARAMETER = 'v';

    private const array TYPES = ['image/png', 'image/jpeg', 'image/webp'];

    public function __construct(
        private PrivateImages $images,
        private UrlGenerator $urls,
        private Router $router,
    ) {}

    /**
     * @throws InvalidArgumentException Gdy plik nie jest obrazem PNG, JPEG albo WebP.
     */
    public function store(ZoneDefinition $zone, ZoneAccount $account, UploadedFile $file): void
    {
        $this->images->store($account, self::ATTRIBUTE, PolygonConfig::AVATAR_DISK, "accounts/{$zone->name}/{$account->token}", $file, self::TYPES);
    }

    public function remove(ZoneAccount $account): void
    {
        $this->images->remove($account, self::ATTRIBUTE, PolygonConfig::AVATAR_DISK);
    }

    public function has(ZoneAccount $account): bool
    {
        return $this->images->path($account, self::ATTRIBUTE) !== null;
    }

    /**
     * Adres podglądu zdjęcia zalogowanego konta (z wersją pliku, więc przeglądarka nie pokaże starego) albo null, gdy
     * konto nie ma zdjęcia albo strefa nie ma profilu — wtedy awatar pokazuje inicjały.
     */
    public function url(ZoneDefinition $zone, ZoneAccount $account): ?string
    {
        $path = $this->images->path($account, self::ATTRIBUTE);
        $route = $zone->routeName(AccountRoutes::AVATAR);

        if ($path === null || ! $this->router->has($route)) {
            return null;
        }

        return $this->urls->route($route, [self::VERSION_PARAMETER => substr(hash('xxh3', $path), 0, 8)]);
    }

    public function file(ZoneAccount $account): ?ImageFile
    {
        return $this->images->file($account, self::ATTRIBUTE, PolygonConfig::AVATAR_DISK);
    }
}
