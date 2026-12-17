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

use Carbon\CarbonImmutable;

/**
 * Wiadomość pobrana przez Contracts\ImapClient: UID w katalogu, nagłówki wątku (`Message-ID`, `In-Reply-To`,
 * `References` bez nawiasów), nadawca, adresy odbiorcy (`To`), temat i treść jako czysty tekst (HTML zamieniony
 * na tekst bez znaczników — nigdy nie jest renderowany). Załączników klient nie pobiera.
 */
final readonly class ImapMessage
{
    /**
     * @param list<string> $references
     * @param list<string> $toEmails
     */
    public function __construct(
        public int $uid,
        public ?string $messageId,
        public string $fromEmail,
        public ?string $fromName,
        public string $subject,
        public string $text,
        public ?CarbonImmutable $sentAt,
        public bool $seen = false,
        public ?string $inReplyTo = null,
        public array $references = [],
        public array $toEmails = [],
    ) {}
}
