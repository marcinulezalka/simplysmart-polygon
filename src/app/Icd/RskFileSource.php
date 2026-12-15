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

namespace Simplysmart\Polygon\Icd;

use Illuminate\Config\Repository;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Factory as HttpFactory;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Carbon;
use Simplysmart\Polygon\DictionarySync\TemporaryFiles;
use Simplysmart\Polygon\Support\PolygonConfig;
use Throwable;

/**
 * Rezerwowe źródło ICD-10: eksport wyszukiwarki RSK3 Centrum e-Zdrowia (`polygon.icd10.rsk_url`/`rsk_hcd`), bez
 * certyfikatu klienta — wewnętrzne, nieudokumentowane API tej strony (`/api/rsk/resource/basic-info/{hcd}`,
 * `/api/rsk/file/download`), ustalone przez odczyt jej skryptów. Icd\IcdUpdater sięga tu dopiero, gdy FHIR
 * (ICD10_URL) jest niedostępny. latestUnseen() pomija pliki edukacyjne (PDF-y tomów) i archiwalne, liczy się tylko
 * z rozszerzeniem `xml` z datą w nazwie (`..._v{RRRR}_{MM}_{DD}`), wybiera najnowszą i pomija ją, jeśli
 * Icd\IcdArchive już ma plik o tym UUID (poprzedni przebieg go zaimportował).
 */
final readonly class RskFileSource
{
    public function __construct(
        private HttpFactory $http,
        private Repository $config,
    ) {}

    /**
     * @throws IcdUnavailable Gdy RSK3 nie odpowiada albo odpowiedź nie jest poprawnym zasobem.
     */
    public function latestUnseen(): ?RskFile
    {
        $candidates = [];

        foreach ($this->files() as $file) {
            if (($file['archived'] ?? null) !== false || ($file['educationFile'] ?? null) !== false) {
                continue;
            }

            $uuid = $file['uuid'] ?? null;
            $fileName = $file['fileName'] ?? null;
            $extension = $file['extension'] ?? null;

            if (! is_string($uuid) || ! is_string($fileName) || ! is_string($extension) || strtolower($extension) !== 'xml') {
                continue;
            }

            $date = self::parsedDate($fileName);

            if ($date === null) {
                continue;
            }

            $candidates[] = new RskFile($uuid, $fileName, $extension, $date);
        }

        if ($candidates === []) {
            return null;
        }

        usort($candidates, static fn(RskFile $a, RskFile $b): int => $b->date <=> $a->date);
        $latest = $candidates[0];

        return IcdArchive::exists("rsk-{$latest->uuid}-") ? null : $latest;
    }

    /**
     * @throws IcdUnavailable Gdy pobranie się nie powiedzie albo odpowiedź nie zawiera pliku.
     */
    public function download(RskFile $file, TemporaryFiles $files): string
    {
        try {
            $response = $this->request()->post($this->baseUrl() . '/api/rsk/file/download', ['uuids' => [$file->uuid]]);
        } catch (ConnectionException $exception) {
            throw IcdUnavailable::because($exception->getMessage());
        }

        $encoded = $response->successful() ? $response->json('zippedFiles') : null;

        if (! is_string($encoded) || $encoded === '') {
            throw IcdUnavailable::because('the RSK3 file download responded with status ' . $response->status() . '.');
        }

        $decoded = base64_decode($encoded, true);

        if ($decoded === false) {
            throw IcdUnavailable::because('the RSK3 file download returned malformed data.');
        }

        $path = $files->path('icd-rsk-');
        file_put_contents($path, $decoded);

        return $path;
    }

    public function archive(RskFile $file, string $path): void
    {
        $name = Carbon::now()->format('Y-m-d_His') . "-rsk-{$file->uuid}-{$file->fileName}.{$file->extension}";
        IcdArchive::store($path, $name);
    }

    /**
     * @return list<array<string, mixed>>
     *
     * @throws IcdUnavailable
     */
    private function files(): array
    {
        try {
            $response = $this->request()->get($this->baseUrl() . '/api/rsk/resource/basic-info/' . $this->config->string(PolygonConfig::ICD10_RSK_HCD));
        } catch (ConnectionException $exception) {
            throw IcdUnavailable::because($exception->getMessage());
        }

        $files = $response->successful() ? $response->json('files') : null;

        if (! is_array($files)) {
            throw IcdUnavailable::because('the RSK3 resource responded with status ' . $response->status() . '.');
        }

        /** @var list<array<string, mixed>> */
        return array_values(array_filter($files, static fn(mixed $file): bool => is_array($file)));
    }

    private function request(): PendingRequest
    {
        return $this->http
            ->acceptJson()
            ->timeout($this->config->integer(PolygonConfig::DICTIONARY_SYNC_TIMEOUT))
            ->retry(max(1, $this->config->integer(PolygonConfig::DICTIONARY_SYNC_RETRIES) + 1), 1000, throw: false);
    }

    private function baseUrl(): string
    {
        return rtrim($this->config->string(PolygonConfig::ICD10_RSK_URL), '/');
    }

    private static function parsedDate(string $fileName): ?Carbon
    {
        if (preg_match('/_v(\d{4})_(\d{2})_(\d{2})$/', $fileName, $matches) !== 1) {
            return null;
        }

        try {
            return Carbon::createFromDate((int) $matches[1], (int) $matches[2], (int) $matches[3])->startOfDay();
        } catch (Throwable) {
            return null;
        }
    }
}
