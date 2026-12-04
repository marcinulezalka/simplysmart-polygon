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

namespace Simplysmart\Polygon\Http\Controllers\Prelaunch;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Simplysmart\Polygon\Consent\ConsentCategory;
use Simplysmart\Polygon\Consent\ConsentRegistry;
use Simplysmart\Polygon\Consent\ConsentRejected;
use Simplysmart\Polygon\Enums\ConsentDecision;

/**
 * Zapis decyzji z paska albo okna zgody na cookies w rejestrze (fetch z resources/js/cookie-consent.js, odpowiedź JSON,
 * limit żądań, bez IP): identyfikator zgody, wersja, decyzja i kategorie.
 */
final readonly class RecordConsentController
{
    public function __invoke(Request $request, ConsentRegistry $registry): JsonResponse
    {
        $request->validate([
            'consent_id' => ['required', 'string', 'size:36'],
            'version' => ['required', 'integer', 'min:0'],
            'decision' => ['required', Rule::enum(ConsentDecision::class)],
            'categories' => ['present', 'array', 'max:' . count(ConsentCategory::cases())],
            'categories.*' => [Rule::enum(ConsentCategory::class)],
        ]);
        $categories = [];

        foreach ($request->array('categories') as $value) {
            $category = is_string($value) ? ConsentCategory::tryFrom($value) : null;

            if ($category !== null) {
                $categories[] = $category;
            }
        }

        try {
            $registry->record($request->string('consent_id')->toString(), $request->integer('version'), $request->enum('decision', ConsentDecision::class) ?? ConsentDecision::Rejected, $categories);
        } catch (ConsentRejected) {
            return new JsonResponse(['recorded' => false], 422);
        }

        return new JsonResponse(['recorded' => true], 201);
    }
}
