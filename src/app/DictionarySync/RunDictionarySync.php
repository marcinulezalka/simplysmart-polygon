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

namespace Simplysmart\Polygon\DictionarySync;

use Illuminate\Config\Repository;
use Illuminate\Container\Container;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Simplysmart\Polygon\Models\DictionarySync;
use Simplysmart\Polygon\Support\PolygonConfig;

/**
 * Zadanie kolejki jednego przebiegu synchronizacji (DictionarySyncs::start()): najwyżej jedno na słownik naraz
 * (ShouldBeUnique po kluczu słownika), bez ponowień — błąd zapisuje runner w przebiegu.
 */
final class RunDictionarySync implements ShouldQueue, ShouldBeUnique
{
    use Queueable;

    public int $tries = 1;

    public int $timeout = 1800;

    public int $uniqueFor;

    public function __construct(
        public readonly string $syncToken,
        public readonly string $dictionary,
    ) {
        $this->uniqueFor = Container::getInstance()->make(Repository::class)->integer(PolygonConfig::DICTIONARY_SYNC_UNIQUE_FOR);
    }

    public function uniqueId(): string
    {
        return $this->dictionary;
    }

    public function handle(DictionarySyncRunner $runner): void
    {
        $sync = DictionarySync::query()->where(DictionarySync::SYNC_TOKEN, $this->syncToken)->first();

        if ($sync !== null) {
            $runner->run($sync);
        }
    }
}
