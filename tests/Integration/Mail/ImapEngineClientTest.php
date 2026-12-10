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

namespace Simplysmart\Polygon\Tests\Integration\Mail;

use Simplysmart\Polygon\Enums\MailEncryption;
use Simplysmart\Polygon\Mail\Imap\ImapEngineClient;
use Simplysmart\Polygon\Mail\Imap\ImapSettings;
use Simplysmart\Polygon\Mail\Imap\ImapUnavailable;
use Simplysmart\Polygon\Security\PublicHost;
use Simplysmart\Polygon\Tests\Fixtures\Security\FakeHostResolver;
use Tests\TestCase;

/**
 * Klient IMAP odrzuca połączenie bez szyfrowania i do hosta spoza sieci publicznej, zanim cokolwiek wyśle.
 */
class ImapEngineClientTest extends TestCase
{
    public function test_a_mailbox_without_encryption_is_refused(): void
    {
        $client = new ImapEngineClient(new PublicHost(FakeHostResolver::publicHosts('imap.example.com')));

        $this->expectException(ImapUnavailable::class);
        $this->expectExceptionMessage(text('polygon::imap.encryption_required'));

        $client->check(new ImapSettings('imap.example.com', ImapSettings::STARTTLS_PORT, null, 'jan', 'haslo'));
    }

    public function test_a_host_inside_the_server_network_is_refused(): void
    {
        $client = new ImapEngineClient(new PublicHost(FakeHostResolver::publicHosts()));

        $this->expectException(ImapUnavailable::class);
        $this->expectExceptionMessage(text('polygon::imap.host_not_public'));

        $client->fetch(new ImapSettings('localhost', ImapSettings::SSL_PORT, MailEncryption::Ssl, 'jan', 'haslo'), null, 10);
    }
}
