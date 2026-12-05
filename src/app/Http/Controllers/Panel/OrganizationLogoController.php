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

namespace Simplysmart\Polygon\Http\Controllers\Panel;

use Illuminate\Contracts\Routing\UrlGenerator;
use Illuminate\Http\RedirectResponse;
use Simplysmart\Polygon\Http\FileResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Routing\Redirector;
use Illuminate\Validation\ValidationException;
use InvalidArgumentException;
use Simplysmart\Polygon\Http\StatusMessage;
use Simplysmart\Polygon\Localization\PackageText;
use Simplysmart\Polygon\Models\Organization;
use Simplysmart\Polygon\Organizations\OrganizationLogo;
use Simplysmart\Polygon\Panel\PanelScreen;
use Simplysmart\Polygon\Queries\Organizations\OrganizationList;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * Logo organizacji na jej karcie (Organizations\OrganizationLogo): podgląd (`organizations.view`, bez cache publicznego,
 * `nosniff`), zapis PNG albo JPEG i usunięcie (`organizations.manage`); powrót do karty z komunikatem.
 */
final readonly class OrganizationLogoController
{
    /** Podgląd logo trzymany prywatnie przez przeglądarkę (adres z numerem wersji). */
    private const int MAX_AGE_SECONDS = 86_400;

    public const string FILE = 'logo';

    public function __construct(
        private OrganizationList $organizations,
        private OrganizationLogo $logos,
        private PanelScreen $screen,
        private Redirector $redirect,
        private UrlGenerator $urls,
    ) {}

    public function show(string $organization): Response
    {
        $file = $this->logos->file($this->find($organization)) ?? throw new NotFoundHttpException();

        return FileResponse::image($file->contents, $file->mimeType, 'logo.' . $file->extension(), self::MAX_AGE_SECONDS);
    }

    public function store(Request $request, string $organization): RedirectResponse
    {
        $found = $this->find($organization);
        $file = $request->validate([
            self::FILE => ['required', 'file', 'image', 'mimes:' . implode(',', OrganizationLogo::EXTENSIONS), 'max:' . OrganizationLogo::MAX_KILOBYTES],
        ], [], PackageText::attributes('panel.organizations.logo.fields', [self::FILE]))[self::FILE];

        try {
            if (! $file instanceof UploadedFile) {
                throw new InvalidArgumentException('No logo file.');
            }

            $this->logos->store($found, $file);
        } catch (InvalidArgumentException) {
            throw ValidationException::withMessages([self::FILE => PackageText::get('panel.organizations.logo.rejected')]);
        }

        return $this->toCard($found, 'panel.organizations.logo.saved');
    }

    public function destroy(string $organization): RedirectResponse
    {
        $found = $this->find($organization);
        $this->logos->remove($found);

        return $this->toCard($found, 'panel.organizations.logo.removed');
    }

    private function find(string $token): Organization
    {
        return $this->organizations->find($token) ?? throw new NotFoundHttpException();
    }

    private function toCard(Organization $organization, string $message): RedirectResponse
    {
        $url = $this->urls->route($this->screen->route(OrganizationController::SHOW), ['organization' => $organization->token]) . '#org-logo';

        return $this->redirect->to($url)->with(StatusMessage::KEY, PackageText::get($message, ['name' => $organization->name]));
    }
}
