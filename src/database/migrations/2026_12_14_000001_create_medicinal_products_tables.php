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
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Simplysmart\Polygon\Database\ColumnNames;
use Simplysmart\Polygon\Database\Columns;
use Simplysmart\Polygon\Database\History;
use Simplysmart\Polygon\Database\IdSlots;
use Simplysmart\Polygon\Models\MedicinalProduct;
use Simplysmart\Polygon\Models\MedicinalProductPackage;

/**
 * Rejestr Produktów Leczniczych (Models\MedicinalProduct, Models\MedicinalProductPackage): produkty po identyfikatorze
 * w rejestrze, opakowania po identyfikatorze opakowania w produkcie; GTIN bez UNIQUE (rejestr go nie gwarantuje).
 */
return new class extends Migration {
    public function up(): void
    {
        Schema::create(MedicinalProduct::TABLE, static function (Blueprint $table): void {
            Columns::base($table);
            $table->string(MedicinalProduct::RPL_ID, 32)->unique();
            $table->string(MedicinalProduct::COMMON_NAME, 500)->nullable();
            $table->string(MedicinalProduct::STRENGTH)->nullable();
            $table->string(MedicinalProduct::FORM)->nullable();
            $table->string(MedicinalProduct::KIND, 64)->nullable();
            $table->string(MedicinalProduct::ATC_CODES, 128)->nullable()->index();
            $table->string(MedicinalProduct::HOLDER)->nullable();
            $table->string(MedicinalProduct::AUTHORISATION_NUMBER, 64)->nullable();
            $table->string(MedicinalProduct::AUTHORISATION_VALIDITY, 64)->nullable();
            $table->string(MedicinalProduct::PROCEDURE_TYPE, 32)->nullable();
            $table->string(ColumnNames::LAST_SYNC_TOKEN, 64)->nullable();
            Columns::closing($table);
            $table->index(ColumnNames::NAME);
        });

        Schema::create(MedicinalProductPackage::TABLE, static function (Blueprint $table): void {
            Columns::base($table);
            $table->foreignId(MedicinalProduct::FOREIGN_KEY)->constrained(MedicinalProduct::TABLE)->cascadeOnDelete();
            $table->string(MedicinalProductPackage::SOURCE_ID, 32);
            $table->string(MedicinalProductPackage::GTIN, 32)->nullable()->index();
            $table->string(MedicinalProductPackage::AVAILABILITY_CATEGORY, 32)->nullable();
            $table->string(ColumnNames::LAST_SYNC_TOKEN, 64)->nullable();
            Columns::closing($table);
            $table->unique([MedicinalProduct::FOREIGN_KEY, MedicinalProductPackage::SOURCE_ID]);
        });

        foreach ([MedicinalProduct::TABLE, MedicinalProductPackage::TABLE] as $name) {
            app(History::class)->create($name);
            app(IdSlots::class)->reserve($name);
        }
    }

    public function down(): void
    {
        foreach ([MedicinalProductPackage::TABLE, MedicinalProduct::TABLE] as $name) {
            app(History::class)->drop($name);
            Schema::dropIfExists($name);
        }
    }
};
