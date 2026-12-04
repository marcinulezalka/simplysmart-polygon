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

namespace Simplysmart\Polygon\Translation;

use RuntimeException;

/**
 * Plik tłumaczeń odrzucony: nieprawidłowy JSON, brak pól szablonu albo kod języka spoza wzoru.
 */
final class TranslationFileRejected extends RuntimeException
{
    public static function because(string $reason): self
    {
        return new self("Translation file rejected: {$reason}");
    }
}
