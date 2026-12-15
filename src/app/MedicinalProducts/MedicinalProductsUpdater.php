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

use Illuminate\Database\DatabaseManager;
use Simplysmart\Polygon\Contracts\MedicinalProductSource;
use Simplysmart\Polygon\Contracts\SyncableDictionary;
use Simplysmart\Polygon\Database\ColumnNames;
use Simplysmart\Polygon\DictionarySync\DictionarySyncResult;
use Simplysmart\Polygon\DictionarySync\DictionarySyncRunner;
use Simplysmart\Polygon\DictionarySync\DictionaryUpsert;
use Simplysmart\Polygon\DictionarySync\RunsThroughSyncRunner;
use Simplysmart\Polygon\DictionarySync\TemporaryFiles;
use Simplysmart\Polygon\Localization\PackageText;
use Simplysmart\Polygon\Models\MedicinalProduct;
use Simplysmart\Polygon\Models\MedicinalProductPackage;

/**
 * Słownik Rejestru Produktów Leczniczych (klucz `medicinal-products`): produkty ze źródła (Contracts\MedicinalProductSource)
 * w paczkach po `dictionary_sync.batch_size`, każda w transakcji — najpierw produkty po `rpl_id`, potem ich opakowania
 * po (produkt, identyfikator opakowania); opakowania skasowane nie trafiają do zapisu. Paczka niczego nie wycofuje:
 * na końcu przebiegu jedna reguła (DictionaryUpsert::deactivateMissing()) wycofuje produkty, a potem opakowania,
 * których przebieg nie widział — każdy rekord liczy się raz. Źródło bez żadnego produktu przerywa przebieg, zanim
 * cokolwiek zostanie wycofane.
 */
final readonly class MedicinalProductsUpdater implements SyncableDictionary
{
    use RunsThroughSyncRunner;

    public const string KEY = 'medicinal-products';

    public function __construct(
        private MedicinalProductSource $source,
        private DictionaryUpsert $upsert,
        private DatabaseManager $database,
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
        return PackageText::get('medicinal_products.label');
    }

    public function sync(string $syncToken, TemporaryFiles $files): DictionarySyncResult
    {
        $products = DictionarySyncResult::empty();
        $packages = DictionarySyncResult::empty();
        $batch = [];

        foreach ($this->source->products($files) as $quote) {
            $batch[] = $quote;

            if (count($batch) >= $this->upsert->batchSize()) {
                [$products, $packages] = $this->storeBatch($batch, $syncToken, $products, $packages);
                $batch = [];
            }
        }

        if ($batch !== []) {
            [$products, $packages] = $this->storeBatch($batch, $syncToken, $products, $packages);
        }

        if ($products->total === 0) {
            throw MedicinalProductsUnavailable::because('the register has no products.');
        }

        $products = $products->withDeactivated($this->upsert->deactivateMissing(MedicinalProduct::query(), $syncToken));
        $packages = $packages->withDeactivated($this->upsert->deactivateMissing(MedicinalProductPackage::query(), $syncToken));

        return $products->plus($packages);
    }

    /**
     * @param list<MedicinalProductQuote> $batch
     *
     * @return array{DictionarySyncResult, DictionarySyncResult}
     */
    private function storeBatch(array $batch, string $syncToken, DictionarySyncResult $products, DictionarySyncResult $packages): array
    {
        return $this->database->connection()->transaction(function () use ($batch, $syncToken, $products, $packages): array {
            $rows = array_map(static fn(MedicinalProductQuote $quote): array => $quote->toRow(), $batch);
            $products = $products->plus($this->upsert->storeBatch(MedicinalProduct::class, [MedicinalProduct::RPL_ID], $rows, $syncToken));

            $query = MedicinalProduct::query()->withoutGlobalScopes();
            $query->whereIn(MedicinalProduct::RPL_ID, array_map(static fn(MedicinalProductQuote $quote): string => $quote->rplId, $batch));
            $ids = $query->pluck(ColumnNames::ID, MedicinalProduct::RPL_ID)->all();

            $packageRows = [];

            foreach ($batch as $quote) {
                $productId = $ids[$quote->rplId] ?? null;

                foreach ($quote->packages as $package) {
                    if ($productId !== null && ! $package->deleted) {
                        $packageRows[] = [
                            MedicinalProduct::FOREIGN_KEY => $productId,
                            MedicinalProductPackage::SOURCE_ID => $package->sourceId,
                            ColumnNames::NAME => $package->description,
                            MedicinalProductPackage::GTIN => $package->gtin,
                            MedicinalProductPackage::AVAILABILITY_CATEGORY => $package->availabilityCategory,
                        ];
                    }
                }
            }

            $packages = $packages->plus($this->upsert->store(MedicinalProductPackage::class, [MedicinalProduct::FOREIGN_KEY, MedicinalProductPackage::SOURCE_ID], $packageRows, $syncToken));

            return [$products, $packages];
        });
    }
}
