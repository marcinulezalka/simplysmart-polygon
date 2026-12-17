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

use Illuminate\Support\Str;
use Simplysmart\Polygon\Mail\Imap\ImapMessage;

/**
 * Czy wiadomość przechodzi reguły filtra skrzynki: reguła `Exclude`, która pasuje, zawsze wygrywa (wiadomość
 * odrzucona, nawet gdy inna reguła `Include` też pasuje); bez żadnej reguły `Exclude` — reguły `Include` decydują
 * jak dotąd (brak którejkolwiek — przepuszcza wszystko; są — wystarczy dopasowanie jednej, logika OR). Dopasowanie
 * to podciąg bez rozróżniania wielkości liter w polu, które reguła wskazuje (Mail\Rules\MailboxRuleField): sam
 * adres nadawcy (nie nazwa wyświetlana), temat albo którykolwiek adres odbiorcy z nagłówka `To`.
 */
final readonly class MatchesMailboxRules
{
    /**
     * @param list<MailboxRule> $rules
     */
    public function matches(ImapMessage $mail, array $rules): bool
    {
        $include = [];

        foreach ($rules as $rule) {
            if ($rule->mode === MailboxRuleMode::Exclude) {
                if ($this->ruleMatches($rule, $mail)) {
                    return false;
                }

                continue;
            }

            $include[] = $rule;
        }

        if ($include === []) {
            return true;
        }

        foreach ($include as $rule) {
            if ($this->ruleMatches($rule, $mail)) {
                return true;
            }
        }

        return false;
    }

    private function ruleMatches(MailboxRule $rule, ImapMessage $mail): bool
    {
        $needle = trim($rule->value);

        if ($needle === '') {
            return false;
        }

        foreach ($this->haystacks($rule->field, $mail) as $haystack) {
            if (Str::contains($haystack, $needle, true)) {
                return true;
            }
        }

        return false;
    }

    /**
     * @return list<string>
     */
    private function haystacks(MailboxRuleField $field, ImapMessage $mail): array
    {
        return match ($field) {
            MailboxRuleField::Sender => [$mail->fromEmail],
            MailboxRuleField::Subject => [$mail->subject],
            MailboxRuleField::Recipient => $mail->toEmails,
        };
    }
}
