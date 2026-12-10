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

namespace Simplysmart\Polygon\Mail\Imap;

use Simplysmart\Polygon\Enums\MailEncryption;

/**
 * Dane połączenia IMAP z modelu skrzynki paczki: serwer, port, szyfrowanie (wymagane — połączenie bez szyfrowania
 * ImapEngineClient odrzuca), login, hasło i katalog.
 */
final readonly class ImapSettings
{
    public const string DEFAULT_FOLDER = 'INBOX';

    /** Port IMAP po SSL/TLS. */
    public const int SSL_PORT = 993;

    /** Port IMAP ze STARTTLS. */
    public const int STARTTLS_PORT = 143;

    public function __construct(
        public string $host,
        public int $port,
        public ?MailEncryption $encryption,
        public string $username,
        #[\SensitiveParameter]
        public string $password,
        public string $folder = self::DEFAULT_FOLDER,
    ) {}
}
