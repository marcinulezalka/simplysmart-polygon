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
use Simplysmart\Polygon\Database\History;
use Simplysmart\Polygon\Models\Invoice;
use Simplysmart\Polygon\Models\InvoiceItem;

/**
 * Faktury od cen brutto i korekty (docs/baza-danych.md §21): faktura liczona od brutto (`prices_gross` — pozycje mają
 * cenę jednostkową brutto, a netto wylicza się z brutto, więc suma brutto zgadza się z zapłaconą kwotą), faktura
 * korygująca wskazuje fakturę korygowaną i przyczynę, a jej pozycja — pozycję korygowaną.
 */
return new class extends Migration {
    public function up(): void
    {
        Schema::table(Invoice::TABLE, static function (Blueprint $table): void {
            $table->boolean(Invoice::PRICES_GROSS)->default(false)->after(Invoice::CURRENCY_CODE);
            $table->foreignId(Invoice::CORRECTED_INVOICE_ID)->nullable()->after(Invoice::PRICES_GROSS)->constrained(Invoice::TABLE)->nullOnDelete();
            $table->string(Invoice::CORRECTION_REASON)->nullable()->after(Invoice::CORRECTED_INVOICE_ID);
        });
        Schema::table(InvoiceItem::TABLE, static function (Blueprint $table): void {
            $table->decimal(InvoiceItem::UNIT_PRICE_GROSS, 12, 2)->nullable()->after(InvoiceItem::UNIT_PRICE_NET);
            $table->foreignId(InvoiceItem::CORRECTED_ITEM_ID)->nullable()->after(Invoice::FOREIGN_KEY)->constrained(InvoiceItem::TABLE)->nullOnDelete();
        });
        app(History::class)->sync(Invoice::TABLE);
        app(History::class)->sync(InvoiceItem::TABLE);
    }

    public function down(): void
    {
        $history = app(History::class);
        $history->dropTriggers(InvoiceItem::TABLE);
        $history->dropTriggers(Invoice::TABLE);
        Schema::table(InvoiceItem::TABLE, static function (Blueprint $table): void {
            $table->dropConstrainedForeignId(InvoiceItem::CORRECTED_ITEM_ID);
            $table->dropColumn(InvoiceItem::UNIT_PRICE_GROSS);
        });
        Schema::table(Invoice::TABLE, static function (Blueprint $table): void {
            $table->dropConstrainedForeignId(Invoice::CORRECTED_INVOICE_ID);
            $table->dropColumn([Invoice::PRICES_GROSS, Invoice::CORRECTION_REASON]);
        });
        $history->sync(Invoice::TABLE);
        $history->sync(InvoiceItem::TABLE);
    }
};
