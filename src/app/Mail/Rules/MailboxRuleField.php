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
 * Pole wiadomości, które reguła filtra skrzynki sprawdza (Mail\Rules\MatchesMailboxRules): adres nadawcy, temat
 * albo którykolwiek adres odbiorcy (nagłówek `To`). Bez etykiet — te należą do paczki, która przechowuje reguły
 * we własnej tabeli (własne klucze tłumaczeń), nie do polygonu.
 */
enum MailboxRuleField: string
{
    case Sender = 'sender';
    case Subject = 'subject';
    case Recipient = 'recipient';
}
