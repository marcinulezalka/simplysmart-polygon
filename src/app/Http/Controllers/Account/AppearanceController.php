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

namespace Simplysmart\Polygon\Http\Controllers\Account;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Routing\Redirector;
use Illuminate\Validation\Rule;
use Simplysmart\Polygon\Contracts\CurrentAccount;
use Simplysmart\Polygon\Enums\ColorTheme;
use Simplysmart\Polygon\Enums\FontSize;
use Simplysmart\Polygon\Http\StatusMessage;
use Simplysmart\Polygon\Localization\PackageText;
use Simplysmart\Polygon\Profile\AccountAppearance;

/**
 * Wygląd zalogowanego konta (Profile\AccountAppearance): zapis trybu kolorów i rozmiaru tekstu — z przełączników w górnym
 * pasku (JSON, odpowiedź 204) albo z formularza profilu (powrót z komunikatem) — i usunięcie (wracają ciasteczka przeglądarki).
 */
final readonly class AppearanceController
{
    public function __construct(
        private CurrentAccount $account,
        private AccountAppearance $appearance,
        private Redirector $redirect,
    ) {}

    public function update(Request $request): RedirectResponse|Response
    {
        $validated = $request->validate([
            AccountAppearance::THEME => ['sometimes', 'string', Rule::enum(ColorTheme::class)],
            AccountAppearance::FONT_SIZE => ['sometimes', 'string', Rule::enum(FontSize::class)],
        ]);
        $theme = $validated[AccountAppearance::THEME] ?? null;
        $fontSize = $validated[AccountAppearance::FONT_SIZE] ?? null;

        $this->appearance->save(
            $this->account->require(),
            is_string($theme) ? ColorTheme::from($theme) : null,
            is_string($fontSize) ? FontSize::from($fontSize) : null,
        );

        return $request->expectsJson() ? new Response(status: Response::HTTP_NO_CONTENT) : $this->back('account.appearance.saved');
    }

    public function destroy(): RedirectResponse
    {
        $this->appearance->reset($this->account->require());

        return $this->back('account.appearance.reset_done');
    }

    private function back(string $message): RedirectResponse
    {
        return $this->redirect->back()->with(StatusMessage::KEY, PackageText::get($message));
    }
}
