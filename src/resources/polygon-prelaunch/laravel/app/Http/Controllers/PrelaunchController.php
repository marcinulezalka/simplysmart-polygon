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

namespace App\Http\Controllers;

use App\Http\Requests\StorePrelaunchSignupRequest;
use App\Models\PrelaunchSignup;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class PrelaunchController extends Controller
{
    public function show(): View
    {
        return view('prelaunch');
    }

    /**
     * Zapis z formularza. Działa w dwóch trybach:
     *  - fetch z JS (Accept: application/json) → 201 JSON, błędy walidacji → 422 JSON,
     *  - zwykły POST bez JS → przekierowanie na stronę z flagą sesji „prelaunch_subscribed”.
     * Ponowny zapis tego samego e-maila aktualizuje wybrane moduły zamiast tworzyć duplikat.
     */
    public function store(StorePrelaunchSignupRequest $request): JsonResponse|RedirectResponse
    {
        PrelaunchSignup::updateOrCreate(
            ['email' => $request->validated('email')],
            [
                'apps' => $request->validated('apps') ?? [],
                'locale' => app()->getLocale(),
            ],
        );

        if ($request->expectsJson()) {
            return response()->json(['status' => 'ok'], 201);
        }

        return redirect()
            ->to(route('prelaunch') . '#zapis')
            ->with('prelaunch_subscribed', true);
    }
}
