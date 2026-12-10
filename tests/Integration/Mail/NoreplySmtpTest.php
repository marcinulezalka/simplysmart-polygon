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

use Illuminate\Mail\Mailer;
use Simplysmart\Polygon\Mail\NoreplySmtp;
use Simplysmart\Polygon\Models\NoreplyMailboxAccount;
use Symfony\Component\Mailer\Transport\Smtp\EsmtpTransport;
use Symfony\Component\Mailer\Transport\Smtp\Stream\SocketStream;
use Tests\TestCase;

/**
 * Mailer SMTP nadawcy „noreply”: serwer, port, szyfrowanie i login z konta organizacji.
 */
class NoreplySmtpTest extends TestCase
{
    public function test_the_mailer_uses_the_server_of_the_noreply_account(): void
    {
        $account = new NoreplyMailboxAccount();
        $account->forceFill(['host' => 'smtp.example.com', 'port' => 465, 'encryption' => 'ssl', 'username' => 'noreply@example.com', 'password' => 'sekret']);

        $mailer = $this->app->make(NoreplySmtp::class)->mailer($account);

        $this->assertInstanceOf(Mailer::class, $mailer);
        $transport = $mailer->getSymfonyTransport();
        $this->assertInstanceOf(EsmtpTransport::class, $transport);
        $stream = $transport->getStream();
        $this->assertInstanceOf(SocketStream::class, $stream);
        $this->assertSame('smtp.example.com', $stream->getHost());
        $this->assertSame(465, $stream->getPort());
        $this->assertTrue($stream->isTLS());
        $this->assertSame('noreply@example.com', $transport->getUsername());
    }
}
