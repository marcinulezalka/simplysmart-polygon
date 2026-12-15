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

namespace Simplysmart\Polygon\Scanner;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Http\UploadedFile;

/**
 * Strona skanu daje się naprawdę zdekodować jako obrazek (`getimagesize()`), nie tylko nazwą i deklarowanym typem —
 * `mimes:jpg,jpeg` samo w sobie przepuszcza plik ze złym albo pustym zrzutem klatki kamery (np. zanim przeglądarka
 * zdążyła dostarczyć pierwszą klatkę strumienia), a dompdf cicho wstawia wtedy do PDF własny obrazek zastępczy
 * zamiast strony. Komunikat: `polygon::scanner.page_unreadable`.
 */
final class ReadablePage implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! $value instanceof UploadedFile || @getimagesize($value->getRealPath()) === false) {
            $fail(text('polygon::scanner.page_unreadable'));
        }
    }
}
