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
use Simplysmart\Polygon\Models\InvoiceItem;

/**
 * Korekty częściowe (docs/baza-danych.md §21): pozycja faktury korygującej zapamiętuje ilość i wartość brutto pozycji
 * korygowanej przed tą korektą (po wcześniejszych korektach), z których powstaje treść „przed” i „po” w Fakturowni.
 */
return new class extends Migration {
    public function up(): void
    {
        Schema::table(InvoiceItem::TABLE, static function (Blueprint $table): void {
            $table->decimal(InvoiceItem::BEFORE_QUANTITY, 12, 3)->nullable()->after(InvoiceItem::CORRECTED_ITEM_ID);
            $table->decimal(InvoiceItem::BEFORE_GROSS, 12, 2)->nullable()->after(InvoiceItem::BEFORE_QUANTITY);
        });
        app(History::class)->sync(InvoiceItem::TABLE);
    }

    public function down(): void
    {
        $history = app(History::class);
        $history->dropTriggers(InvoiceItem::TABLE);
        Schema::table(InvoiceItem::TABLE, static function (Blueprint $table): void {
            $table->dropColumn([InvoiceItem::BEFORE_QUANTITY, InvoiceItem::BEFORE_GROSS]);
        });
        $history->sync(InvoiceItem::TABLE);
    }
};
