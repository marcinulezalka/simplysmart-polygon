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

namespace Simplysmart\Polygon\Tests\Mail;

use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Simplysmart\Polygon\Mail\Imap\ImapMessage;
use Simplysmart\Polygon\Mail\Rules\MailboxRule;
use Simplysmart\Polygon\Mail\Rules\MailboxRuleField;
use Simplysmart\Polygon\Mail\Rules\MailboxRuleMode;
use Simplysmart\Polygon\Mail\Rules\MatchesMailboxRules;

/**
 * Dopasowanie reguł filtra skrzynki (Mail\Rules\MatchesMailboxRules): biała lista (`Include`), czarna lista
 * (`Exclude`, zawsze wygrywa), brak reguł i dopasowanie po polu, które reguła wskazuje.
 */
final class MatchesMailboxRulesTest extends TestCase
{
    #[Test]
    public function a_mail_with_no_rules_at_all_passes(): void
    {
        $matcher = new MatchesMailboxRules();

        $this->assertTrue($matcher->matches(self::mail(), []));
    }

    #[Test]
    public function with_only_include_rules_one_match_is_enough(): void
    {
        $matcher = new MatchesMailboxRules();
        $rules = [
            new MailboxRule(MailboxRuleField::Subject, MailboxRuleMode::Include, 'faktura'),
            new MailboxRule(MailboxRuleField::Sender, MailboxRuleMode::Include, '@klient.pl'),
        ];

        $this->assertTrue($matcher->matches(self::mail(from: 'jan@klient.pl', subject: 'Pytanie'), $rules));
        $this->assertFalse($matcher->matches(self::mail(from: 'jan@inny.pl', subject: 'Pytanie'), $rules));
    }

    #[Test]
    public function with_only_an_exclude_rule_everything_passes_except_the_match(): void
    {
        $matcher = new MatchesMailboxRules();
        $rules = [new MailboxRule(MailboxRuleField::Sender, MailboxRuleMode::Exclude, '@spam.pl')];

        $this->assertTrue($matcher->matches(self::mail(from: 'jan@klient.pl'), $rules));
        $this->assertFalse($matcher->matches(self::mail(from: 'biuro@spam.pl'), $rules));
    }

    #[Test]
    public function an_exclude_rule_always_wins_over_a_matching_include_rule(): void
    {
        $matcher = new MatchesMailboxRules();
        $rules = [
            new MailboxRule(MailboxRuleField::Sender, MailboxRuleMode::Include, '@klient.pl'),
            new MailboxRule(MailboxRuleField::Subject, MailboxRuleMode::Exclude, 'newsletter'),
        ];

        $this->assertFalse($matcher->matches(self::mail(from: 'jan@klient.pl', subject: 'Newsletter miesięczny'), $rules));
    }

    #[Test]
    public function the_sender_field_checks_only_the_address_not_the_display_name(): void
    {
        $matcher = new MatchesMailboxRules();
        $rules = [new MailboxRule(MailboxRuleField::Sender, MailboxRuleMode::Include, 'spam')];

        $this->assertFalse($matcher->matches(self::mail(from: 'jan@klient.pl', fromName: 'Spam Jan'), $rules));
    }

    #[Test]
    public function the_recipient_field_checks_every_to_address(): void
    {
        $matcher = new MatchesMailboxRules();
        $rules = [new MailboxRule(MailboxRuleField::Recipient, MailboxRuleMode::Include, 'sprzedaz@')];

        $this->assertTrue($matcher->matches(self::mail(toEmails: ['biuro@firma.pl', 'sprzedaz@firma.pl']), $rules));
        $this->assertFalse($matcher->matches(self::mail(toEmails: ['biuro@firma.pl']), $rules));
    }

    /**
     * @param list<string> $toEmails
     */
    private static function mail(string $from = 'jan@klient.pl', ?string $fromName = null, string $subject = 'Temat', array $toEmails = []): ImapMessage
    {
        return new ImapMessage(1, 'abc@klient.pl', $from, $fromName, $subject, 'Treść', null, toEmails: $toEmails);
    }
}
