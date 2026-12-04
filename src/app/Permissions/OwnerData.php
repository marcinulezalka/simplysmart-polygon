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

namespace Simplysmart\Polygon\Permissions;

/**
 * Dane nowego właściciela strefy: imię i nazwisko oraz adres e-mail (logowanie kodem z e-maila, PIN przy pierwszym
 * logowaniu).
 */
final readonly class OwnerData
{
    public function __construct(
        public string $name,
        public string $email,
    ) {}
}
