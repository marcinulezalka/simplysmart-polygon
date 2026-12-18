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

namespace Simplysmart\Polygon\Documentation\Contracts;

use Simplysmart\Polygon\Documentation\DocumentationPage;

/**
 * Renderuje `.pg-doc__columns` (spis boczny, treść, spis treści strony, przełącznik stron) jednej strony w jednej
 * strefie: domyślnie `Documentation\StaticColumnsRenderer` (czyta artefakt wyeksportowany `wiki:export`), a w
 * środowisku deweloperskim z `simplysmart/wiki` — `Simplysmart\Wiki\Documentation\LiveColumnsRenderer` (renderuje na
 * żywo, nadpisuje ten binding). Nagłówek (`partials/header.blade.php`) i reszta `layout.blade.php` zostają poza tym
 * kontraktem — zawsze żywe, bo niosą CSRF i preferencje zalogowanego.
 */
interface DocumentationColumnsRenderer
{
    public function render(DocumentationPage $page, string $zone): string;
}
