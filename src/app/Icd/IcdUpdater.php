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

use Generator;
use Illuminate\Config\Repository;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Factory as HttpFactory;
use Illuminate\Http\Client\PendingRequest;
use Simplysmart\Polygon\Contracts\SyncableDictionary;
use Simplysmart\Polygon\DictionarySync\DictionarySyncResult;
use Simplysmart\Polygon\DictionarySync\DictionarySyncRunner;
use Simplysmart\Polygon\DictionarySync\DictionaryUpsert;
use Simplysmart\Polygon\DictionarySync\RunsThroughSyncRunner;
use Simplysmart\Polygon\DictionarySync\TemporaryFiles;
use Simplysmart\Polygon\Localization\PackageText;
use Simplysmart\Polygon\Models\IcdCode;
use Simplysmart\Polygon\Support\PolygonConfig;

/**
 * Słownik ICD-10 (klucz KEY, Contracts\SyncableDictionary) z Centrum e-Zdrowia: zasób FHIR w JSON z
 * `polygon.icd10.url` — ValueSet (`expansion.contains`, rekurencyjnie, albo `compose.include[].concept`) albo
 * CodeSystem (`concept`, rekurencyjnie; kod nadrzędny z zagnieżdżenia). Serwer CeZ wymaga certyfikatu klienta już na
 * poziomie uzgadniania TLS — `polygon.icd10.cert*`. Gdy FHIR jest niedostępny albo zwróci zasób bez kodów
 * (IcdUnavailable), sync() sięga po rezerwowe źródło — eksport wyszukiwarki RSK3 bez certyfikatu (Icd\RskFileSource)
 * — i importuje najnowszy, jeszcze nie zaimportowany plik przez Icd\IcdImporter. Plik już wcześniej zaimportowany
 * (RskFileSource::latestUnseen() zwraca null) kończy przebieg bez zmian i **bez** wycofywania — bez świeżego pełnego
 * stanu słownika z tego przebiegu wycofanie byłoby błędne. Źródło przebiegu (SOURCE_API/SOURCE_FILE) trafia do
 * DictionarySyncResult::$source, zapisywane osobno przez DictionarySync\DictionarySyncRunner. probe() sprawdza samo
 * połączenie z FHIR, bez zapisu czegokolwiek — do diagnostyki w panelu, poza kolejką synchronizacji.
 */
final readonly class IcdUpdater implements SyncableDictionary
{
    use RunsThroughSyncRunner;

    public const string KEY = 'icd-10';

    public const string SOURCE_API = 'api';

    public const string SOURCE_FILE = 'file';

    public function __construct(
        private HttpFactory $http,
        private Repository $config,
        private IcdImporter $importer,
        private DictionaryUpsert $upsert,
        private RskFileSource $rsk,
        private DictionarySyncRunner $syncRunner,
    ) {}

    protected function syncRunner(): DictionarySyncRunner
    {
        return $this->syncRunner;
    }

    public function key(): string
    {
        return self::KEY;
    }

    public function label(): string
    {
        return PackageText::get('icd10.label');
    }

    public function sync(string $syncToken, TemporaryFiles $files): DictionarySyncResult
    {
        try {
            $rows = iterator_to_array(self::concepts($this->fetch()), false);

            if ($rows === []) {
                throw IcdUnavailable::because('the source returned no codes.');
            }

            $result = $this->importer->store($rows, $syncToken)->withSource(self::SOURCE_API);
        } catch (IcdUnavailable) {
            $fileResult = $this->syncFromFile($syncToken, $files);

            if ($fileResult === null) {
                return DictionarySyncResult::empty()->withSource(self::SOURCE_FILE);
            }

            $result = $fileResult;
        }

        $query = IcdCode::query()->where(IcdCode::SYSTEM, IcdCode::ICD10);

        return $result->withDeactivated($this->upsert->deactivateMissing($query, $syncToken));
    }

    /**
     * Szybki test połączenia z FHIR (bez ponowień, krótki jawny limit czasu) — do przycisku diagnostycznego panelu,
     * poza kolejką synchronizacji; niczego nie zapisuje.
     */
    public function probe(): bool
    {
        try {
            return $this->request(retries: 0, timeout: min(5, $this->config->integer(PolygonConfig::DICTIONARY_SYNC_TIMEOUT)))
                ->get($this->config->string(PolygonConfig::ICD10_URL))
                ->successful();
        } catch (ConnectionException) {
            return false;
        }
    }

    /**
     * Najnowszy, jeszcze nie zaimportowany plik RSK3; `null` — nic nowego (przebieg bez zmian) albo brak
     * kandydatów.
     *
     * @throws IcdUnavailable Gdy RSK3 jest niedostępny.
     */
    private function syncFromFile(string $syncToken, TemporaryFiles $files): ?DictionarySyncResult
    {
        $latest = $this->rsk->latestUnseen();

        if ($latest === null) {
            return null;
        }

        $path = $this->rsk->download($latest, $files);
        $result = $this->importer->import($path, syncToken: $syncToken)->withSource(self::SOURCE_FILE);
        $this->rsk->archive($latest, $path);

        return $result;
    }

    /**
     * Kody zasobu FHIR (ValueSet albo CodeSystem) jako wiersze `code`, `name`, `parent`.
     *
     * @param array<array-key, mixed> $resource
     *
     * @return Generator<int, array{code: string, name: string, parent: string|null}>
     */
    public static function concepts(array $resource): Generator
    {
        $expansion = $resource['expansion'] ?? null;

        if (is_array($expansion) && is_array($expansion['contains'] ?? null)) {
            yield from self::tree($expansion['contains'], null);

            return;
        }

        $compose = $resource['compose'] ?? null;

        if (is_array($compose) && is_array($compose['include'] ?? null)) {
            foreach ($compose['include'] as $include) {
                if (is_array($include) && is_array($include['concept'] ?? null)) {
                    yield from self::tree($include['concept'], null);
                }
            }

            return;
        }

        if (is_array($resource['concept'] ?? null)) {
            yield from self::tree($resource['concept'], null);
        }
    }

    /**
     * @param array<array-key, mixed> $nodes
     *
     * @return Generator<int, array{code: string, name: string, parent: string|null}>
     */
    private static function tree(array $nodes, ?string $parent): Generator
    {
        foreach ($nodes as $node) {
            if (! is_array($node)) {
                continue;
            }

            $code = is_string($node['code'] ?? null) ? trim($node['code']) : '';
            $name = is_string($node['display'] ?? null) ? trim($node['display']) : '';

            if ($code !== '' && $name !== '') {
                yield ['code' => $code, 'name' => $name, 'parent' => $parent];
            }

            $children = $node['contains'] ?? $node['concept'] ?? null;

            if (is_array($children)) {
                yield from self::tree($children, $code !== '' ? $code : $parent);
            }
        }
    }

    /**
     * @return array<array-key, mixed>
     *
     * @throws IcdUnavailable Gdy CeZ nie odpowiada albo odpowiedź nie jest zasobem FHIR w JSON.
     */
    private function fetch(): array
    {
        try {
            $response = $this->request(
                retries: $this->config->integer(PolygonConfig::DICTIONARY_SYNC_RETRIES),
                timeout: $this->config->integer(PolygonConfig::DICTIONARY_SYNC_TIMEOUT),
            )->get($this->config->string(PolygonConfig::ICD10_URL));
        } catch (ConnectionException $exception) {
            throw IcdUnavailable::because($exception->getMessage());
        }

        $resource = $response->successful() ? $response->json() : null;

        if (! is_array($resource)) {
            throw IcdUnavailable::because('the source responded with status ' . $response->status() . '.');
        }

        return $resource;
    }

    /**
     * Żądanie do FHIR z certyfikatem klienta, gdy skonfigurowany (`polygon.icd10.cert*`).
     */
    private function request(int $retries, int $timeout): PendingRequest
    {
        $request = $this->http
            ->acceptJson()
            ->timeout($timeout)
            ->retry(max(1, $retries + 1), 1000, throw: false);
        $cert = $this->config->get(PolygonConfig::ICD10_CERT);

        if (! is_string($cert) || $cert === '') {
            return $request;
        }

        $password = $this->config->get(PolygonConfig::ICD10_CERT_PASSWORD);
        $key = $this->config->get(PolygonConfig::ICD10_CERT_KEY);

        return $request->withOptions([
            'cert' => is_string($password) && $password !== '' ? [$cert, $password] : $cert,
            ...(is_string($key) && $key !== '' ? ['ssl_key' => is_string($password) && $password !== '' ? [$key, $password] : $key] : []),
        ]);
    }
}
