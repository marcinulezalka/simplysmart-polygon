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
use Illuminate\Http\UploadedFile;
use Illuminate\Routing\Redirector;
use Simplysmart\Polygon\Contracts\CurrentAccount;
use Simplysmart\Polygon\Contracts\CurrentZone;
use Simplysmart\Polygon\Http\AccountRoutes;
use Simplysmart\Polygon\Http\FileResponse;
use Simplysmart\Polygon\Http\StatusMessage;
use Simplysmart\Polygon\Profile\AccountAvatar;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * Awatar zalogowanego konta w każdej strefie (Profile\AccountAvatar): update() zapisuje inicjały, kolor etykiety
 * i zdjęcie (PNG, JPEG albo WebP do 2 MB) albo usuwa zdjęcie i wraca na profil strefy z komunikatem (teksty
 * `account.avatar.*`, strefa może je nadpisać); show() oddaje odszyfrowane zdjęcie tylko właścicielowi (adres bez
 * identyfikatora konta — zawsze bieżące konto), z długą prywatną pamięcią podręczną, bo adres niesie numer wersji.
 */
final readonly class AvatarController
{
    private const int MAX_AGE_SECONDS = 31_536_000;

    public function __construct(
        private CurrentZone $zone,
        private CurrentAccount $account,
        private AccountAvatar $avatars,
        private Redirector $redirect,
    ) {}

    public function show(): Response
    {
        $photo = $this->avatars->photo($this->account->require()) ?? throw new NotFoundHttpException();

        return FileResponse::image($photo->contents, $photo->mimeType, 'avatar.' . $photo->extension(), self::MAX_AGE_SECONDS);
    }

    public function update(Request $request): RedirectResponse
    {
        $request->validate([
            AccountAvatar::FIELD_INITIALS => ['required', 'string', 'regex:' . AccountAvatar::INITIALS_PATTERN],
            AccountAvatar::FIELD_COLOR => ['required', 'string', 'regex:' . AccountAvatar::COLOR_PATTERN],
            AccountAvatar::FIELD_PHOTO => ['nullable', 'file', 'mimes:' . implode(',', AccountAvatar::PHOTO_EXTENSIONS), 'max:' . AccountAvatar::MAX_PHOTO_KILOBYTES],
            AccountAvatar::FIELD_REMOVE_PHOTO => ['nullable', 'boolean'],
        ], [], [
            AccountAvatar::FIELD_INITIALS => text('account.avatar.initials'),
            AccountAvatar::FIELD_COLOR => text('account.avatar.color'),
            AccountAvatar::FIELD_PHOTO => text('account.avatar.photo'),
        ]);

        $photo = $request->file(AccountAvatar::FIELD_PHOTO);
        $saved = $this->avatars->save(
            $this->account->require(),
            $request->string(AccountAvatar::FIELD_INITIALS)->value(),
            $request->string(AccountAvatar::FIELD_COLOR)->value(),
            $photo instanceof UploadedFile ? $photo : null,
            $request->boolean(AccountAvatar::FIELD_REMOVE_PHOTO),
        );

        if (! $saved) {
            return $this->profile()->withErrors([AccountAvatar::FIELD_PHOTO => text('account.avatar.photo_failed')])->withInput();
        }

        return $this->profile()->with(StatusMessage::KEY, text('account.avatar.saved'));
    }

    private function profile(): RedirectResponse
    {
        return $this->redirect->route($this->zone->get()->routeName(AccountRoutes::PROFILE));
    }
}
