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

namespace Simplysmart\Polygon\Mail\Rules;

/**
 * Jedna reguła filtra skrzynki dla Mail\Rules\MatchesMailboxRules: pole, tryb i szukany fragment. Paczka, która
 * przechowuje reguły we własnej tabeli, mapuje swoje aktywne wiersze na listę tych DTO przed wywołaniem serwisu —
 * polygon nie zna pojęcia aktywności reguły, dostaje już gotową listę.
 */
final readonly class MailboxRule
{
    public function __construct(
        public MailboxRuleField $field,
        public MailboxRuleMode $mode,
        public string $value,
    ) {}
}
