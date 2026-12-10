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

namespace Simplysmart\Polygon\Whistleblowing;

use Simplysmart\Polygon\Enums\WhistleblowingCategory;

/**
 * Zgłoszenie z formularza sygnalisty: dziedzina, opis naruszenia, osoba, której dotyczy, oraz — dobrowolnie — imię
 * i nazwisko i kontakt sygnalisty (bez nich zgłoszenie jest anonimowe).
 */
final readonly class ReportData
{
    public function __construct(
        public WhistleblowingCategory $category,
        public string $description,
        public ?string $concernedPerson,
        public ?string $reporterName,
        public ?string $reporterContact,
    ) {}
}
