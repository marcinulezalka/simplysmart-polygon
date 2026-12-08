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
use Simplysmart\Polygon\Mail\PrelaunchSignUpMail;
use Simplysmart\Polygon\Support\PolygonConfig;

/**
 * Zapis z publicznej strony startowej Polygon (`polygon.home`): adres i opcjonalna nazwa branży trafiają jednym mailem (Mail\PrelaunchSignUpMail) do skrzynki wsparcia (`polygon.prelaunch.notify_email`).
 * Wywoływane z JS strony (fetch), odpowiedź JSON.
 */
final readonly class SignUpForPrelaunchController
{
    /** Najdłuższa nazwa branży — walidacja zgłoszenia i `maxlength` pola formularza. */
    public const int INDUSTRY_MAX_LENGTH = 120;

    public function __construct(
        private Mailer $mailer,
        private Repository $config,
    ) {}

    public function __invoke(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'email' => ['required', 'string', 'email:rfc', 'max:255'],
            'industry' => ['nullable', 'string', 'max:' . self::INDUSTRY_MAX_LENGTH],
        ]);

        /** @var string $email */
        $email = $validated['email'];
        /** @var string|null $industry */
        $industry = $validated['industry'] ?? null;

        $this->mailer->to($this->config->string(PolygonConfig::PRELAUNCH_NOTIFY_EMAIL))->send(new PrelaunchSignUpMail(
            $email,
            $industry,
        ));

        return new JsonResponse(['ok' => true]);
    }
}
