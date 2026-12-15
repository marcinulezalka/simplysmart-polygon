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
use Simplysmart\Polygon\Contracts\SyncableDictionary;
use Simplysmart\Polygon\DictionarySync\DictionarySyncResult;
use Simplysmart\Polygon\DictionarySync\DictionaryUpsert;
use Simplysmart\Polygon\DictionarySync\RunsThroughSyncRunner;
use Simplysmart\Polygon\DictionarySync\TemporaryFiles;
use Simplysmart\Polygon\Localization\PackageText;
use Simplysmart\Polygon\Models\IcdCode;
use Simplysmart\Polygon\Support\PolygonConfig;

/**
 * Słownik ICD-10 (klucz KEY, Contracts\SyncableDictionary) z Centrum e-Zdrowia: zasób FHIR w JSON z
 * `polygon.icd10.url` — ValueSet (`expansion.contains`, rekurencyjnie, albo `compose.include[].concept`) albo
 * CodeSystem (`concept`, rekurencyjnie; kod nadrzędny z zagnieżdżenia). Zapis przez Icd\IcdImporter::store(), potem
 * wycofanie kodów, których zasób nie podał. Odpowiedź bez żadnego kodu kończy przebieg błędem, zanim cokolwiek
 * zostanie wycofane. Serwer CeZ wymaga certyfikatu klienta już na poziomie uzgadniania TLS — `polygon.icd10.cert*`.
 */
final readonly class IcdUpdater implements SyncableDictionary
{
    use RunsThroughSyncRunner;

    public const string KEY = 'icd-10';

    public function __construct(
        private HttpFactory $http,
        private Repository $config,
        private IcdImporter $importer,
        private DictionaryUpsert $upsert,
    ) {}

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
        $rows = iterator_to_array(self::concepts($this->fetch()), false);

        if ($rows === []) {
            throw IcdUnavailable::because('the source returned no codes.');
        }

        $result = $this->importer->store($rows, $syncToken);
        $query = IcdCode::query()->where(IcdCode::SYSTEM, IcdCode::ICD10);

        return $result->withDeactivated($this->upsert->deactivateMissing($query, $syncToken));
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
        $request = $this->http
            ->acceptJson()
            ->timeout($this->config->integer(PolygonConfig::DICTIONARY_SYNC_TIMEOUT))
            ->retry(max(1, $this->config->integer(PolygonConfig::DICTIONARY_SYNC_RETRIES) + 1), 1000, throw: false);
        $cert = $this->config->get(PolygonConfig::ICD10_CERT);

        if (is_string($cert) && $cert !== '') {
            $password = $this->config->get(PolygonConfig::ICD10_CERT_PASSWORD);
            $key = $this->config->get(PolygonConfig::ICD10_CERT_KEY);
            $request = $request->withOptions([
                'cert' => is_string($password) && $password !== '' ? [$cert, $password] : $cert,
                ...(is_string($key) && $key !== '' ? ['ssl_key' => is_string($password) && $password !== '' ? [$key, $password] : $key] : []),
            ]);
        }

        try {
            $response = $request->get($this->config->string(PolygonConfig::ICD10_URL));
        } catch (ConnectionException $exception) {
            throw IcdUnavailable::because($exception->getMessage());
        }

        $resource = $response->successful() ? $response->json() : null;

        if (! is_array($resource)) {
            throw IcdUnavailable::because('the source responded with status ' . $response->status() . '.');
        }

        return $resource;
    }
}
