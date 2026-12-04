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
use Simplysmart\Polygon\Models\CookieConsent;

/**
 * Rejestr zgód na pliki cookies (Consent\ConsentRegistry): tylko dopisywanie, bez kolumn standardowych i historii, bez IP
 * i danych osobowych — losowy identyfikator zgody z ciasteczka, wersja schematu zgody, decyzja i kategorie.
 */
return new class extends Migration {
    public function up(): void
    {
        Schema::create(CookieConsent::TABLE, static function (Blueprint $table): void {
            $table->id();
            $table->timestamp(CookieConsent::RECORDED_AT)->index();
            $table->string(CookieConsent::CONSENT_ID, 36)->index();
            $table->unsignedInteger(CookieConsent::VERSION);
            $table->string(CookieConsent::DECISION, 16);
            $table->json(CookieConsent::CATEGORIES);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists(CookieConsent::TABLE);
    }
};
