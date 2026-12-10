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

namespace Simplysmart\Polygon\Tests\Fixtures\Mail;

use Simplysmart\Polygon\Models\ImapMailbox;

/**
 * Model skrzynki IMAP bez tabeli — test Models\ImapMailbox (szyfrowanie i ukrywanie hasła, odczyt ustawień).
 */
final class ImapMailboxFixture extends ImapMailbox
{
    /** Własne pola ukryte modelu paczki — hasło skrzynki i tak zostaje ukryte (ImapMailbox::getHidden()). */
    protected $hidden = ['smtp_password'];
}
