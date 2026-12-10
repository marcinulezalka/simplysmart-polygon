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

namespace Simplysmart\Polygon\Mail;

use Illuminate\Contracts\Mail\Mailer;
use Illuminate\Mail\MailManager;
use Simplysmart\Polygon\Enums\MailEncryption;
use Simplysmart\Polygon\Models\NoreplyMailboxAccount;

/**
 * Mailer SMTP nadawcy „noreply” organizacji, złożony przez MailManager::build() z danych konta (serwer, port,
 * szyfrowanie, login, hasło) bez rejestrowania w config('mail.mailers') — jedno miejsce tej konfiguracji dla
 * OrganizationMailer i SmtpNoreplyMailer.
 */
final readonly class NoreplySmtp
{
    public function __construct(
        private MailManager $manager,
    ) {}

    public function mailer(NoreplyMailboxAccount $account): Mailer
    {
        return $this->manager->build([
            'transport' => 'smtp',
            'host' => $account->host,
            'port' => $account->port,
            'scheme' => MailEncryption::smtpScheme($account->encryption),
            'username' => $account->username,
            'password' => $account->password,
        ]);
    }
}
