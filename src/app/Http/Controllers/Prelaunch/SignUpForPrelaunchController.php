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

use Illuminate\Config\Repository;
use Illuminate\Contracts\Mail\Mailer;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Simplysmart\Polygon\Mail\PrelaunchSignUpMail;
use Simplysmart\Polygon\Prelaunch\PrelaunchApp;
use Simplysmart\Polygon\Support\PolygonConfig;

/**
 * Zapis z publicznej strony startowej Polygon (`polygon.home`): adres i wybrane aplikacje (Prelaunch\PrelaunchApp)
 * trafiają jednym mailem (Mail\PrelaunchSignUpMail) do skrzynki wsparcia (`polygon.prelaunch.notify_email`).
 * Wywoływane z JS strony (fetch), odpowiedź JSON.
 */
final readonly class SignUpForPrelaunchController
{
    public function __construct(
        private Mailer $mailer,
        private Repository $config,
    ) {}

    public function __invoke(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'email' => ['required', 'string', 'email:rfc', 'max:255'],
            'apps' => ['array'],
            'apps.*' => [Rule::in(array_map(static fn(PrelaunchApp $app): string => $app->value, PrelaunchApp::cases()))],
        ]);

        /** @var string $email */
        $email = $validated['email'];
        /** @var list<string> $appKeys */
        $appKeys = $validated['apps'] ?? [];
        $apps = array_values(array_filter(array_map(PrelaunchApp::tryFrom(...), $appKeys)));

        $this->mailer->to($this->config->string(PolygonConfig::PRELAUNCH_NOTIFY_EMAIL))->send(new PrelaunchSignUpMail(
            $email,
            array_map(static fn(PrelaunchApp $app): string => $app->label(), $apps),
        ));

        return new JsonResponse(['ok' => true]);
    }
}
