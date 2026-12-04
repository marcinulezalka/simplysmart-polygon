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
use Illuminate\Contracts\Filesystem\Factory as FilesystemFactory;
use Illuminate\Contracts\Filesystem\Filesystem;
use Illuminate\Http\UploadedFile;
use InvalidArgumentException;
use Simplysmart\Polygon\Contracts\HasJsonAttributes;

/**
 * Obrazy rekordów na prywatnym dysku (awatar konta, logo organizacji): plik `<katalog>/<nazwa>-<hash>.<ext>` poza
 * katalogiem publicznym, ścieżka i typ w `json_attributes.<atrybut>`. Typ z zawartości pliku, nie z nazwy; nowy plik
 * usuwa poprzedni. Dysk z klucza configu (puste — domyślny dysk aplikacji).
 */
final readonly class PrivateImages
{
    /** Rozszerzenie dla typu MIME. */
    public const array EXTENSIONS = ['image/png' => 'png', 'image/jpeg' => 'jpg', 'image/webp' => 'webp'];

    /** Typ MIME dla rozszerzenia ustalonego z zawartości. */
    private const array TYPES = ['png' => 'image/png', 'jpg' => 'image/jpeg', 'jpeg' => 'image/jpeg', 'webp' => 'image/webp'];

    private const string PATH = 'path';

    private const string MIME = 'mime';

    public function __construct(
        private FilesystemFactory $filesystems,
        private Config $config,
    ) {}

    /**
     * Zapisuje obraz i usuwa poprzedni.
     *
     * @param list<string> $types Dozwolone typy MIME (z EXTENSIONS).
     *
     * @throws InvalidArgumentException Gdy plik nie jest obrazem dozwolonego typu albo nie da się go odczytać.
     */
    public function store(HasJsonAttributes $record, string $attribute, string $diskKey, string $directory, UploadedFile $file, array $types): void
    {
        $mime = self::TYPES[strtolower((string) $file->guessExtension())] ?? null;
        $contents = $file->get();

        if ($mime === null || ! in_array($mime, $types, true) || ! is_string($contents) || $contents === '') {
            throw new InvalidArgumentException("The {$attribute} must be an image of type: " . implode(', ', $types) . '.');
        }

        $path = $directory . '/' . $attribute . '-' . substr(hash('xxh3', $contents), 0, 16) . '.' . self::EXTENSIONS[$mime];
        $previous = $this->path($record, $attribute);

        $this->disk($diskKey)->put($path, $contents);
        $record->putJsonAttributes([$attribute => [self::PATH => $path, self::MIME => $mime]]);

        if ($previous !== null && $previous !== $path) {
            $this->disk($diskKey)->delete($previous);
        }
    }

    public function remove(HasJsonAttributes $record, string $attribute, string $diskKey): void
    {
        $previous = $this->path($record, $attribute);

        if ($previous === null) {
            return;
        }

        $record->putJsonAttributes([$attribute => null]);
        $this->disk($diskKey)->delete($previous);
    }

    /**
     * Ścieżka obrazu na dysku albo null, gdy go nie ustawiono.
     */
    public function path(HasJsonAttributes $record, string $attribute): ?string
    {
        return $this->entry($record, $attribute)[self::PATH] ?? null;
    }

    /**
     * Obraz albo null, gdy go nie ustawiono (albo zniknął z dysku).
     */
    public function file(HasJsonAttributes $record, string $attribute, string $diskKey): ?ImageFile
    {
        $entry = $this->entry($record, $attribute);
        $contents = isset($entry[self::PATH]) ? $this->disk($diskKey)->get($entry[self::PATH]) : null;

        return is_string($contents) && isset($entry[self::MIME]) ? new ImageFile($contents, $entry[self::MIME]) : null;
    }

    /**
     * @return array{path?: string, mime?: string}
     */
    private function entry(HasJsonAttributes $record, string $attribute): array
    {
        $entry = $record->jsonAttribute($attribute);

        if (! is_array($entry) || ! is_string($entry[self::PATH] ?? null) || ! is_string($entry[self::MIME] ?? null) || ! isset(self::EXTENSIONS[$entry[self::MIME]])) {
            return [];
        }

        return [self::PATH => $entry[self::PATH], self::MIME => $entry[self::MIME]];
    }

    private function disk(string $key): Filesystem
    {
        $disk = $this->config->get($key);

        return $this->filesystems->disk(is_string($disk) && $disk !== '' ? $disk : null);
    }
}
