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

namespace Simplysmart\Polygon\Organizations;

use Illuminate\Http\UploadedFile;
use InvalidArgumentException;
use Simplysmart\Polygon\Files\ImageFile;
use Simplysmart\Polygon\Files\PrivateImages;
use Simplysmart\Polygon\Models\Organization;
use Simplysmart\Polygon\Support\PolygonConfig;

/**
 * Logo organizacji (Files\PrivateImages): PNG albo JPEG (formaty, które pokazuje każdy klient poczty) na dysku
 * `polygon.organizations.logo_disk` w `organizations/<token>/`, ścieżka i typ w `json_attributes.logo`. Trafia do layoutu
 * maili wysyłanych w imieniu organizacji (Mail\MailLogos) — bez własnego logo organizacja dziedziczy logo najbliższej
 * organizacji nadrzędnej.
 */
final readonly class OrganizationLogo
{
    public const string ATTRIBUTE = 'logo';

    /** Dozwolone rozszerzenia przesyłanego pliku (reguła walidacji `mimes`). */
    public const array EXTENSIONS = ['png', 'jpg', 'jpeg'];

    /** Największy rozmiar logo w KB (reguła walidacji `max`; mail z dużym obrazem wolno się otwiera). */
    public const int MAX_KILOBYTES = 512;

    private const array TYPES = ['image/png', 'image/jpeg'];

    public function __construct(
        private PrivateImages $images,
    ) {}

    /**
     * @throws InvalidArgumentException Gdy plik nie jest obrazem PNG albo JPEG.
     */
    public function store(Organization $organization, UploadedFile $file): void
    {
        $this->images->store($organization, self::ATTRIBUTE, PolygonConfig::ORGANIZATION_LOGO_DISK, "organizations/{$organization->token}", $file, self::TYPES);
    }

    public function remove(Organization $organization): void
    {
        $this->images->remove($organization, self::ATTRIBUTE, PolygonConfig::ORGANIZATION_LOGO_DISK);
    }

    /**
     * Wersja logo do adresu podglądu (zmienia się z każdym plikiem) albo null, gdy organizacja nie ma własnego logo.
     */
    public function version(Organization $organization): ?string
    {
        $path = $this->images->path($organization, self::ATTRIBUTE);

        return $path === null ? null : substr(hash('xxh3', $path), 0, 8);
    }

    public function file(Organization $organization): ?ImageFile
    {
        return $this->images->file($organization, self::ATTRIBUTE, PolygonConfig::ORGANIZATION_LOGO_DISK);
    }

    /**
     * Logo organizacji albo najbliższej nadrzędnej, która je ma, z organizacją, do której należy; null — żadna nie ma.
     *
     * @return array{organization: Organization, file: ImageFile}|null
     */
    public function inherited(Organization $organization): ?array
    {
        $seen = [];

        for ($current = $organization; $current !== null && ! isset($seen[$current->id]); $current = $current->parent) {
            $seen[$current->id] = true;
            $file = $this->file($current);

            if ($file !== null) {
                return ['organization' => $current, 'file' => $file];
            }
        }

        return null;
    }
}
