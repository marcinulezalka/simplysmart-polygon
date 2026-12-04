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

namespace Simplysmart\Polygon\Http\Controllers;

use Simplysmart\Polygon\View\FlagIcons;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * Plik SVG flagi (`/polygon/flagi/{kod}.svg`, View\FlagIcons) dla `<x-polygon::flag>` i obrazków ładowanych dopiero
 * po wyborze kraju albo języka. Kod spoza zestawu dostaje neutralną flagę; długi cache i `nosniff` (flaga kodu się
 * nie zmienia, SVG bez skryptów z paczki).
 */
final readonly class FlagController
{
    public const string ROUTE = 'flags.show';

    private const int MAX_AGE_SECONDS = 31_536_000;

    public function __invoke(string $flag): BinaryFileResponse
    {
        $path = FlagIcons::path($flag) ?? throw new NotFoundHttpException();

        return new BinaryFileResponse($path, 200, [
            'Content-Type' => 'image/svg+xml',
            'Cache-Control' => 'public, max-age=' . self::MAX_AGE_SECONDS . ', immutable',
            'X-Content-Type-Options' => 'nosniff',
            'Content-Security-Policy' => "default-src 'none'; style-src 'unsafe-inline'",
        ]);
    }
}
