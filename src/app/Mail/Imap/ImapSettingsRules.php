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

use Illuminate\Validation\Rule;
use Simplysmart\Polygon\Enums\MailEncryption;
use Simplysmart\Polygon\Models\ImapMailbox;
use Simplysmart\Polygon\Rules\PublicHost;

/**
 * Reguły walidacji formularza skrzynki IMAP (pola Models\ImapMailbox), wspólne dla paczek: host tylko publiczny,
 * szyfrowanie wymagane (SSL albo STARTTLS — bez „bez szyfrowania”), hasło wymagane tylko przy nowej skrzynce.
 */
final readonly class ImapSettingsRules
{
    public const int TEXT_MAX = 255;

    public const int FOLDER_MAX = 100;

    public function __construct(
        private PublicHost $publicHost,
    ) {}

    /**
     * @return array<string, list<mixed>>
     */
    public function rules(bool $passwordRequired): array
    {
        return [
            ImapMailbox::HOST => ['required', 'string', 'max:' . self::TEXT_MAX, $this->publicHost],
            ImapMailbox::PORT => ['required', 'integer', 'between:1,65535'],
            ImapMailbox::ENCRYPTION => ['required', Rule::enum(MailEncryption::class)],
            ImapMailbox::USERNAME => ['required', 'string', 'max:' . self::TEXT_MAX],
            ImapMailbox::PASSWORD => [$passwordRequired ? 'required' : 'nullable', 'string', 'max:' . self::TEXT_MAX],
            ImapMailbox::FOLDER => ['required', 'string', 'max:' . self::FOLDER_MAX],
        ];
    }
}
