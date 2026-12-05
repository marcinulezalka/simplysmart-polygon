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
use Simplysmart\Polygon\Files\EncryptedFiles;
use Simplysmart\Polygon\Files\ImageFile;
use Simplysmart\Polygon\Http\AccountRoutes;
use Simplysmart\Polygon\Models\ZoneAccount;
use Simplysmart\Polygon\Support\Initials;
use Simplysmart\Polygon\Zones\ZoneDefinition;

/**
 * Awatar konta każdej strefy: inicjały, kolor etykiety i opcjonalne zdjęcie, zapisane per osoba
 * w `json_default_settings.avatar` (`initials`, `color`, `photo`, `photo_mime`). Zdjęcie twarzy to dane osobowe, więc
 * leży zaszyfrowane na prywatnym dysku (Files\EncryptedFiles), a adres podglądu (trasa `account.avatar`, tylko
 * właściciel) niesie numer wersji pliku. Bez zapisu: inicjały z nazwy (Support\Initials), kolor DEFAULT_COLOR, bez
 * zdjęcia.
 */
final readonly class AccountAvatar
{
    /** Klucz ustawienia w `json_default_settings` konta. */
    public const string SETTING = 'avatar';

    /** Pola formularza awatara (Http\Controllers\Account\AvatarController). */
    public const string FIELD_INITIALS = 'avatar_initials';

    public const string FIELD_COLOR = 'avatar_color';

    public const string FIELD_PHOTO = 'avatar';

    public const string FIELD_REMOVE_PHOTO = 'avatar_remove';

    /** Kolor etykiety bez zapisu. */
    public const string DEFAULT_COLOR = '#0F766E';

    /** Najwyższy rozmiar przesłanego zdjęcia (reguła `max` walidacji, w KB). */
    public const int MAX_PHOTO_KILOBYTES = 2048;

    /** Rozszerzenia przyjmowanych zdjęć (reguła `mimes` walidacji). */
    public const array PHOTO_EXTENSIONS = ['png', 'jpg', 'jpeg', 'webp'];

    /** Inicjały: jedna albo dwie litery dowolnego alfabetu. */
    public const string INITIALS_PATTERN = '/^\p{L}{1,2}$/u';

    /** Kolor: #RRGGBB. */
    public const string COLOR_PATTERN = '/^#[0-9A-Fa-f]{6}$/';

    /** Parametr adresu podglądu z wersją zdjęcia (url()). */
    public const string VERSION_PARAMETER = 'v';

    private const string DIRECTORY = 'avatars';

    private const array PHOTO_TYPES = ['image/png', 'image/jpeg', 'image/webp'];

    private const string KEY_INITIALS = 'initials';

    private const string KEY_COLOR = 'color';

    private const string KEY_PHOTO = 'photo';

    private const string KEY_PHOTO_MIME = 'photo_mime';

    public function __construct(
        private EncryptedFiles $files,
        private UrlGenerator $urls,
        private Router $router,
    ) {}

    public function initials(ZoneAccount $account): string
    {
        return $this->stored($account, self::KEY_INITIALS) ?? Initials::of($account->displayName(), $account->emailAddress());
    }

    public function color(ZoneAccount $account): string
    {
        return $this->stored($account, self::KEY_COLOR) ?? self::DEFAULT_COLOR;
    }

    public function hasPhoto(ZoneAccount $account): bool
    {
        return $this->stored($account, self::KEY_PHOTO) !== null;
    }

    /**
     * Adres podglądu zdjęcia (z numerem wersji, więc przeglądarka może go trzymać i nie pokaże starego) albo null bez
     * zdjęcia — wtedy awatar pokazuje inicjały.
     */
    public function url(ZoneDefinition $zone, ZoneAccount $account): ?string
    {
        $version = $this->files->version($this->stored($account, self::KEY_PHOTO));
        $route = $zone->routeName(AccountRoutes::AVATAR);

        return $version !== null && $this->router->has($route) ? $this->urls->route($route, [self::VERSION_PARAMETER => $version]) : null;
    }

    /**
     * Odszyfrowane zdjęcie albo null, gdy konto zdjęcia nie ma (albo pliku już nie ma na dysku).
     */
    public function photo(ZoneAccount $account): ?ImageFile
    {
        $contents = $this->files->get($this->stored($account, self::KEY_PHOTO));

        return $contents !== null ? new ImageFile($contents, $this->stored($account, self::KEY_PHOTO_MIME) ?? 'image/png') : null;
    }

    /**
     * Dane <x-polygon::avatar>: inicjały, adres zdjęcia i kolor.
     */
    public function data(ZoneDefinition $zone, ZoneAccount $account): AvatarData
    {
        return new AvatarData($this->initials($account), $this->url($zone, $account), $this->color($account));
    }

    /**
     * Zapisuje awatar; nowe zdjęcie zastępuje poprzednie (stary plik usunięty), $removePhoto bez nowego zdjęcia usuwa
     * bieżące. Pozostałe ustawienia `json_default_settings` zostają.
     *
     * @return bool false, gdy nowego zdjęcia nie udało się zapisać na dysku (reszta awatara wtedy też nie jest zapisana).
     */
    public function save(ZoneAccount $account, string $initials, string $color, ?UploadedFile $photo, bool $removePhoto): bool
    {
        $path = $this->stored($account, self::KEY_PHOTO);
        $mime = $this->stored($account, self::KEY_PHOTO_MIME);

        if ($photo !== null) {
            $newPath = $this->files->put(self::DIRECTORY, $photo);

            if ($newPath === null) {
                return false;
            }

            $this->files->delete($path);
            $path = $newPath;
            $mime = in_array($photo->getMimeType(), self::PHOTO_TYPES, true) ? $photo->getMimeType() : null;
        } elseif ($removePhoto) {
            $this->files->delete($path);
            $path = null;
            $mime = null;
        }

        $account->putDefaultSettings([self::SETTING => [
            self::KEY_INITIALS => mb_strtoupper($initials),
            self::KEY_COLOR => strtoupper($color),
            self::KEY_PHOTO => $path,
            self::KEY_PHOTO_MIME => $mime,
        ]]);

        return true;
    }

    private function stored(ZoneAccount $account, string $key): ?string
    {
        $value = $account->defaultSetting(self::SETTING . '.' . $key);

        return is_string($value) && $value !== '' ? $value : null;
    }
}
