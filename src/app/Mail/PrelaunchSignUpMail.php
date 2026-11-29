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

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/**
 * Powiadomienie skrzynki wsparcia (`polygon.prelaunch.notify_email`) o zapisie na publicznej stronie startowej
 * Polygon (`polygon.home`) — nie jest mailem strefy (Mail\ZoneMailable): adres nie jest kontem żadnej strefy.
 */
final class PrelaunchSignUpMail extends Mailable implements ShouldQueue
{
    use Queueable;

    /**
     * @param list<string> $apps Nazwy wybranych aplikacji (etykiety, nie klucze).
     */
    public function __construct(
        public readonly string $email,
        public readonly array $apps,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: text_email('prelaunch_signup.subject'));
    }

    public function content(): Content
    {
        return new Content(html: 'polygon::mail.prelaunch-signup');
    }
}
