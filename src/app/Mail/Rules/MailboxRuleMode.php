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
 * Tryb reguły filtra skrzynki (Mail\Rules\MatchesMailboxRules): `Include` zakłada akcję po dopasowaniu (biała
 * lista — wystarczy jedna dopasowana reguła), `Exclude` ją blokuje i zawsze wygrywa, nawet gdy inna reguła
 * dopasowania też pasuje. Bez etykiet — patrz Mail\Rules\MailboxRuleField.
 */
enum MailboxRuleMode: string
{
    case Include = 'include';
    case Exclude = 'exclude';
}
