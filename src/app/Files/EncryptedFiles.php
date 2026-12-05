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

namespace Simplysmart\Polygon\Files;

use Illuminate\Contracts\Config\Repository as Config;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Contracts\Encryption\StringEncrypter;
use Illuminate\Contracts\Filesystem\Factory as FilesystemFactory;
use Illuminate\Contracts\Filesystem\Filesystem;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Str;
use Simplysmart\Polygon\Support\PolygonConfig;

/**
 * Pliki osobiste (zdjęcie awatara, wzór podpisu, pieczątka) na prywatnym dysku `polygon.files.encrypted_disk`:
 * zaszyfrowane kluczem aplikacji, pod losową nazwą — nowa nazwa przy każdym zapisie, więc z niej liczy się numer wersji
 * adresu (version()), który pozwala przeglądarce trzymać plik w pamięci podręcznej bez ryzyka starej wersji.
 */
final readonly class EncryptedFiles
{
    private const string EXTENSION = '.enc';

    public function __construct(
        private FilesystemFactory $filesystems,
        private StringEncrypter $encrypter,
        private Config $config,
    ) {}

    /**
     * Zapisuje zaszyfrowany plik w katalogu $directory.
     *
     * @return string|null Ścieżka zapisanego pliku albo null, gdy zapis się nie udał.
     */
    public function put(string $directory, UploadedFile|string $file): ?string
    {
        $path = trim($directory, '/') . '/' . Str::random(40) . self::EXTENSION;
        $contents = is_string($file) ? $file : $file->get();

        if (! is_string($contents) || ! $this->disk()->put($path, $this->encrypter->encryptString($contents))) {
            return null;
        }

        return $path;
    }

    /**
     * Odszyfrowana treść albo null, gdy ścieżki nie ma, pliku już nie ma na dysku albo nie da się go odszyfrować.
     */
    public function get(?string $path): ?string
    {
        $contents = $path !== null ? $this->disk()->get($path) : null;

        if ($contents === null) {
            return null;
        }

        try {
            return $this->encrypter->decryptString($contents);
        } catch (DecryptException) {
            return null;
        }
    }

    public function delete(?string $path): void
    {
        if ($path !== null) {
            $this->disk()->delete($path);
        }
    }

    /**
     * Numer wersji pliku do adresu (zmienia się z każdym nowym plikiem) albo null bez pliku.
     */
    public function version(?string $path): ?string
    {
        return $path !== null ? substr(hash('sha256', $path), 0, 12) : null;
    }

    private function disk(): Filesystem
    {
        $disk = $this->config->get(PolygonConfig::ENCRYPTED_DISK);

        return $this->filesystems->disk(is_string($disk) && $disk !== '' ? $disk : null);
    }
}
