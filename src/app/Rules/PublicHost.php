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

namespace Simplysmart\Polygon\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Simplysmart\Polygon\Security\PublicHost as PublicHostCheck;

/**
 * Host spoza sieci serwera (Security\PublicHost): odrzuca localhost, adresy prywatne i zastrzeżone oraz nazwy, które
 * się nie rozwiązują — pole hosta, z którym łączy się serwer (docs/strefy.md → „Bezpieczeństwo żądań”).
 */
final readonly class PublicHost implements ValidationRule
{
    public function __construct(
        private PublicHostCheck $hosts,
    ) {}

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_string($value) || ! $this->hosts->allows($value)) {
            $fail(text('forms.public_host'));
        }
    }
}
