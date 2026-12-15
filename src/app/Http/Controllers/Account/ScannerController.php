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

use Illuminate\Http\Request;
use Simplysmart\Polygon\Http\FileResponse;
use Simplysmart\Polygon\Scanner\ScannedDocument;
use Simplysmart\Polygon\Scanner\ScannerAccess;
use Simplysmart\Polygon\Scanner\ScanPages;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;

/**
 * Skaner dokumentów (<x-polygon::scanner>): strony zdjęte zatwierdzoną kamerą stacji wracają jako jeden PDF
 * (`<name>.pdf`, inline). Przeglądarka bez zatwierdzonej kamery na stacji (Scanner\ScannerAccess) dostaje 403. PDF
 * nie zostaje na serwerze — zapisuje go miejsce, które osadziło skaner (np. strefa dopisuje plik do swojego formularza).
 */
final readonly class ScannerController
{
    private const string PDF_MIME = 'application/pdf';

    public function store(Request $request, ScannerAccess $access, ScanPages $pages, ScannedDocument $document): Response
    {
        if ($access->cameras($request) === []) {
            throw new AccessDeniedHttpException();
        }

        $validated = $request->validate($pages->rules());
        $name = $validated[ScanPages::NAME_FIELD] ?? null;
        $uploaded = $request->file(ScanPages::PAGES_FIELD);
        $files = is_array($uploaded) ? array_values($uploaded) : [];

        return FileResponse::inline($document->render($files), self::PDF_MIME, (is_string($name) && $name !== '' ? $name : ScanPages::DEFAULT_NAME) . '.pdf');
    }
}
