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

namespace Simplysmart\Polygon\MedicinalProducts;

use DOMElement;
use Generator;
use Illuminate\Config\Repository;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Factory as HttpFactory;
use Illuminate\Http\Client\RequestException;
use Simplysmart\Polygon\Contracts\MedicinalProductSource;
use Simplysmart\Polygon\DictionarySync\TemporaryFiles;
use Simplysmart\Polygon\Support\PolygonConfig;
use XMLReader;

/**
 * Pełny raport XML Rejestru Produktów Leczniczych (rejestry.ezdrowie.gov.pl, eksport danych v6): plik pobierany
 * strumieniowo do pliku tymczasowego przebiegu, czytany przez XMLReader po jednym `produktLeczniczy` (expand()
 * pojedynczego węzła), więc pamięć nie rośnie z wielkością rejestru. Atrybuty produktu: `id`, `nazwaProduktu`,
 * `nazwaPowszechnieStosowana`, `moc`, `nazwaPostaciFarmaceutycznej`, `rodzajPreparatu`, `podmiotOdpowiedzialny`,
 * `numerPozwolenia`, `waznoscPozwolenia`, `typProcedury`; dzieci `kodyATC/kodATC` i `opakowania/opakowanie`
 * (`id`, `kodGTIN`, `kategoriaDostepnosci`, `skasowane`, `jednostkiOpakowania/jednostkaOpakowania`).
 */
final readonly class RplXmlReport implements MedicinalProductSource
{
    private const string ROOT = 'produktyLecznicze';

    private const string PRODUCT = 'produktLeczniczy';

    private const string DELETED = 'TAK';

    private const int NAME_MAX = 255;

    private const int LONG_MAX = 500;

    private const int SHORT_MAX = 64;

    private const int CODE_MAX = 32;

    public function __construct(
        private HttpFactory $http,
        private Repository $config,
    ) {}

    public function products(TemporaryFiles $files): iterable
    {
        $path = $files->path('rpl-');
        $this->download($path);

        return $this->read($path);
    }

    /**
     * Odczyt zapisanego raportu (także pliku testowego).
     *
     * @return Generator<int, MedicinalProductQuote>
     *
     * @throws MedicinalProductsUnavailable Gdy pliku nie da się otworzyć albo nie jest raportem RPL.
     */
    public function read(string $path): Generator
    {
        $reader = new XMLReader();
        $internalErrors = libxml_use_internal_errors(true);
        libxml_clear_errors();

        if (! $reader->open($path, null, LIBXML_NONET | LIBXML_COMPACT)) {
            libxml_use_internal_errors($internalErrors);

            throw MedicinalProductsUnavailable::because('cannot open the report file.');
        }

        $seenRoot = false;

        try {
            $more = $reader->read();

            while ($more) {
                if ($reader->nodeType === XMLReader::ELEMENT && ! $seenRoot) {
                    $seenRoot = true;

                    if ($reader->localName !== self::ROOT) {
                        throw MedicinalProductsUnavailable::because("unexpected root element [{$reader->localName}].");
                    }
                } elseif ($reader->nodeType === XMLReader::ELEMENT && $reader->localName === self::PRODUCT) {
                    $node = @$reader->expand();

                    if (! $node instanceof DOMElement) {
                        self::failOnXmlErrors();

                        throw MedicinalProductsUnavailable::because('malformed XML: a product cannot be read.');
                    }

                    $quote = $this->product($node);

                    if ($quote !== null) {
                        yield $quote;
                    }

                    $more = $reader->next();

                    continue;
                }

                $more = $reader->read();
            }

            self::failOnXmlErrors();
        } finally {
            $reader->close();
            libxml_clear_errors();
            libxml_use_internal_errors($internalErrors);
        }

        if (! $seenRoot) {
            throw MedicinalProductsUnavailable::because('the report is empty or not XML.');
        }
    }

    /**
     * @throws MedicinalProductsUnavailable
     */
    private function download(string $path): void
    {
        $url = $this->config->string(PolygonConfig::MEDICINAL_PRODUCTS_URL);

        try {
            $response = $this->http
                ->timeout($this->config->integer(PolygonConfig::DICTIONARY_SYNC_TIMEOUT))
                ->retry(max(1, $this->config->integer(PolygonConfig::DICTIONARY_SYNC_RETRIES) + 1), 1000, throw: false)
                ->sink($path)
                ->get($url);
        } catch (ConnectionException|RequestException $exception) {
            throw MedicinalProductsUnavailable::because($exception->getMessage());
        }

        if (! $response->successful()) {
            throw MedicinalProductsUnavailable::because('the register responded with status ' . $response->status() . '.');
        }
    }

    private function product(DOMElement $node): ?MedicinalProductQuote
    {
        $rplId = self::attribute($node, 'id', self::CODE_MAX);
        $name = self::attribute($node, 'nazwaProduktu', self::NAME_MAX);

        if ($rplId === null || $name === null) {
            return null;
        }

        $atcCodes = [];

        foreach ($node->getElementsByTagNameNS('*', 'kodATC') as $code) {
            $value = trim($code->textContent);

            if ($value !== '' && ! in_array($value, $atcCodes, true)) {
                $atcCodes[] = $value;
            }
        }

        $packages = [];

        foreach ($node->getElementsByTagNameNS('*', 'opakowanie') as $package) {
            $quote = $this->package($package);

            if ($quote !== null) {
                $packages[] = $quote;
            }
        }

        return new MedicinalProductQuote(
            rplId: $rplId,
            name: $name,
            commonName: self::attribute($node, 'nazwaPowszechnieStosowana', self::LONG_MAX),
            strength: self::attribute($node, 'moc', self::NAME_MAX),
            form: self::attribute($node, 'nazwaPostaciFarmaceutycznej', self::NAME_MAX),
            kind: self::attribute($node, 'rodzajPreparatu', self::SHORT_MAX),
            atcCodes: $atcCodes,
            holder: self::attribute($node, 'podmiotOdpowiedzialny', self::NAME_MAX),
            authorisationNumber: self::attribute($node, 'numerPozwolenia', self::SHORT_MAX),
            authorisationValidity: self::attribute($node, 'waznoscPozwolenia', self::SHORT_MAX),
            procedureType: self::attribute($node, 'typProcedury', self::CODE_MAX),
            packages: $packages,
        );
    }

    private function package(DOMElement $node): ?MedicinalProductPackageQuote
    {
        $sourceId = self::attribute($node, 'id', self::CODE_MAX);

        if ($sourceId === null) {
            return null;
        }

        $gtin = MedicinalProductPackageQuote::normalizeGtin($node->getAttribute('kodGTIN'));
        $units = [];

        foreach ($node->getElementsByTagNameNS('*', 'jednostkaOpakowania') as $unit) {
            $parts = array_map(
                static fn(string $attribute): string => trim($unit->getAttribute($attribute)),
                ['liczbaOpakowan', 'rodzajOpakowania', 'pojemnosc', 'jednostkaPojemnosci', 'informacjeDodatkowe'],
            );
            $text = trim(implode(' ', array_filter($parts, static fn(string $part): bool => $part !== '')));

            if ($text !== '') {
                $units[] = $text;
            }
        }

        $description = $units === [] ? ($gtin ?? $sourceId) : implode(' + ', $units);

        return new MedicinalProductPackageQuote(
            sourceId: $sourceId,
            gtin: $gtin === null ? null : mb_substr($gtin, 0, self::CODE_MAX),
            description: mb_substr($description, 0, self::NAME_MAX),
            availabilityCategory: self::attribute($node, 'kategoriaDostepnosci', self::CODE_MAX),
            deleted: strtoupper(trim($node->getAttribute('skasowane'))) === self::DELETED,
        );
    }

    /**
     * Ucięty albo uszkodzony plik przerywa odczyt — przebieg kończy się błędem, zanim cokolwiek zostanie wycofane.
     *
     * @throws MedicinalProductsUnavailable
     */
    private static function failOnXmlErrors(): void
    {
        foreach (libxml_get_errors() as $error) {
            if ($error->level >= LIBXML_ERR_ERROR) {
                throw MedicinalProductsUnavailable::because('malformed XML at line ' . $error->line . ': ' . trim($error->message));
            }
        }
    }

    private static function attribute(DOMElement $node, string $name, int $max): ?string
    {
        $value = trim((string) preg_replace('/\s+/u', ' ', $node->getAttribute($name)));

        return $value === '' ? null : mb_substr($value, 0, $max);
    }
}
