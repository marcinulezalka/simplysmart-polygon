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
use Illuminate\Contracts\View\View;
use Simplysmart\Polygon\Prelaunch\LegalDocument;

/**
 * Dokument prawny strony startowej Polygon (`polygon.privacy`, `polygon.cookies`, `public.php`, AccessTier::Public):
 * polityka prywatności albo polityka cookies — który, mówi domyślny parametr trasy `document`.
 */
final readonly class ShowLegalDocumentController
{
    public function __construct(
        private Repository $config,
    ) {}

    public function __invoke(string $document): View
    {
        return view('polygon::prelaunch.legal', [
            'document' => LegalDocument::from($document),
            'replace' => LegalDocument::replacements($this->config),
        ]);
    }
}
