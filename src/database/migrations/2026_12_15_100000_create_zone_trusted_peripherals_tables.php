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

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Schema;
use Simplysmart\Polygon\Database\ZoneTables;
use Simplysmart\Polygon\Zones\ZoneTable;

/**
 * Tabela `<strefa>_trusted_peripherals` (Database\ZoneTables::createPeripherals()) każdej strefy, która ma już
 * zaufane urządzenia, a nie ma jeszcze urządzeń peryferyjnych — strefy założone przed tą migracją. Strefa zakładana
 * później dostaje tabelę z ZoneTables::create().
 */
return new class extends Migration {
    public function up(): void
    {
        $tables = app(ZoneTables::class);

        foreach ($this->zones() as $zone) {
            if (! Schema::hasTable(ZoneTable::TrustedPeripherals->for($zone))) {
                $tables->createPeripherals($zone);
            }
        }
    }

    public function down(): void
    {
        foreach ($this->zones() as $zone) {
            Schema::dropIfExists(ZoneTable::TrustedPeripherals->for($zone));
        }
    }

    /**
     * Strefy z tabelą zaufanych urządzeń w bieżącej bazie (bez schematu lista obejmuje każdą bazę serwera MySQL).
     *
     * @return list<string>
     */
    private function zones(): array
    {
        $suffix = '_' . ZoneTable::TrustedDevices->value;
        $zones = [];

        foreach (Schema::getTableListing(Schema::getCurrentSchemaName(), schemaQualified: false) as $name) {
            if (is_string($name) && str_ends_with($name, $suffix)) {
                $zones[] = substr($name, 0, -strlen($suffix));
            }
        }

        return $zones;
    }
};
