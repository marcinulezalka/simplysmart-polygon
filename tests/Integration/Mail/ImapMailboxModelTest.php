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

use Illuminate\Support\Facades\Validator;
use Simplysmart\Polygon\Enums\MailEncryption;
use Simplysmart\Polygon\Models\ImapMailbox;
use Simplysmart\Polygon\Mail\Imap\ImapSettings;
use Simplysmart\Polygon\Mail\Imap\ImapSettingsRules;
use Simplysmart\Polygon\Rules\PublicHost as PublicHostRule;
use Simplysmart\Polygon\Security\PublicHost;
use Simplysmart\Polygon\Tests\Fixtures\Mail\ImapMailboxFixture;
use Simplysmart\Polygon\Tests\Fixtures\Security\FakeHostResolver;
use Tests\TestCase;

/**
 * Wspólny model skrzynki IMAP paczek (Models\ImapMailbox) i reguły jej formularza
 * (Mail\Imap\ImapSettingsRules).
 */
class ImapMailboxModelTest extends TestCase
{
    public function test_the_password_is_encrypted_at_rest_and_hidden_from_serialization(): void
    {
        $mailbox = self::mailbox([ImapMailbox::PASSWORD => 'tajne-haslo']);

        $stored = $mailbox->getAttributes()[ImapMailbox::PASSWORD];

        $this->assertIsString($stored);
        $this->assertNotSame('tajne-haslo', $stored);
        $this->assertSame('tajne-haslo', decrypt($stored, false));
        $this->assertArrayNotHasKey(ImapMailbox::PASSWORD, $mailbox->toArray());
    }

    public function test_imap_settings_read_the_encryption_saved_as_text_or_enum(): void
    {
        $text = self::mailbox([ImapMailbox::ENCRYPTION => 'tls', ImapMailbox::PORT => '143'])->imapSettings();
        $missing = self::mailbox([ImapMailbox::ENCRYPTION => '', ImapMailbox::FOLDER => ''])->imapSettings();

        $this->assertSame(MailEncryption::Tls, $text->encryption);
        $this->assertSame(ImapSettings::STARTTLS_PORT, $text->port);
        $this->assertSame('tajne', $text->password);
        $this->assertNull($missing->encryption);
        $this->assertSame(ImapSettings::DEFAULT_FOLDER, $missing->folder);
    }

    public function test_the_form_rules_require_encryption_and_a_public_host(): void
    {
        $rules = new ImapSettingsRules(new PublicHostRule(new PublicHost(FakeHostResolver::publicHosts('imap.example.com'))));
        $data = [ImapMailbox::HOST => 'localhost', ImapMailbox::PORT => 993, ImapMailbox::ENCRYPTION => '', ImapMailbox::USERNAME => 'jan', ImapMailbox::FOLDER => 'INBOX'];

        $errors = Validator::make($data, $rules->rules(passwordRequired: false))->errors();

        $this->assertTrue($errors->has(ImapMailbox::HOST));
        $this->assertTrue($errors->has(ImapMailbox::ENCRYPTION));
        $this->assertFalse($errors->has(ImapMailbox::PASSWORD));
        $this->assertTrue(Validator::make($data, $rules->rules(passwordRequired: true))->errors()->has(ImapMailbox::PASSWORD));
    }

    /**
     * @param array<string, mixed> $attributes
     */
    private static function mailbox(array $attributes): ImapMailboxFixture
    {
        return (new ImapMailboxFixture())->forceFill([
            ImapMailbox::HOST => 'imap.example.com',
            ImapMailbox::PORT => 993,
            ImapMailbox::ENCRYPTION => 'ssl',
            ImapMailbox::USERNAME => 'jan',
            ImapMailbox::PASSWORD => 'tajne',
            ImapMailbox::FOLDER => 'INBOX',
            ...$attributes,
        ]);
    }
}
