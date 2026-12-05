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
use Simplysmart\Polygon\Http\FileResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Routing\Redirector;
use Illuminate\Validation\ValidationException;
use InvalidArgumentException;
use Simplysmart\Polygon\Contracts\CurrentAccount;
use Simplysmart\Polygon\Contracts\CurrentZone;
use Simplysmart\Polygon\Http\AccountRoutes;
use Simplysmart\Polygon\Http\StatusMessage;
use Simplysmart\Polygon\Localization\PackageText;
use Simplysmart\Polygon\Profile\AccountAvatar;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * Zdjęcie awatara zalogowanego konta (Profile\AccountAvatar): podgląd tylko dla właściciela (bez cache, `nosniff`),
 * zapis PNG, JPEG albo WebP do 2 MB i usunięcie; powrót na profil z komunikatem.
 */
final readonly class AvatarController
{
    public const string FILE = 'avatar';

    public function __construct(
        private CurrentZone $zone,
        private CurrentAccount $account,
        private AccountAvatar $avatars,
        private Redirector $redirect,
    ) {}

    public function show(): Response
    {
        $file = $this->avatars->file($this->account->require()) ?? throw new NotFoundHttpException();

        return FileResponse::image($file->contents, $file->mimeType, 'avatar.' . $file->extension());
    }

    public function store(Request $request): RedirectResponse
    {
        $file = $request->validate([
            self::FILE => ['required', 'file', 'image', 'mimes:' . implode(',', AccountAvatar::EXTENSIONS), 'max:' . AccountAvatar::MAX_KILOBYTES],
        ], [], PackageText::attributes('account.profile.fields', [self::FILE]))[self::FILE];

        try {
            if (! $file instanceof UploadedFile) {
                throw new InvalidArgumentException('No avatar file.');
            }

            $this->avatars->store($this->zone->get(), $this->account->require(), $file);
        } catch (InvalidArgumentException) {
            throw ValidationException::withMessages([self::FILE => PackageText::get('account.profile.photo_rejected')]);
        }

        return $this->toProfile('account.profile.photo_saved');
    }

    public function destroy(): RedirectResponse
    {
        $this->avatars->remove($this->account->require());

        return $this->toProfile('account.profile.photo_removed');
    }

    private function toProfile(string $message): RedirectResponse
    {
        return $this->redirect->route($this->zone->get()->routeName(AccountRoutes::PROFILE))->with(StatusMessage::KEY, PackageText::get($message));
    }
}
