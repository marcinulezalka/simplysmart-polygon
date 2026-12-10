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

namespace Simplysmart\Polygon\Models;

use Simplysmart\Polygon\Enums\MailEncryption;
use Simplysmart\Polygon\Mail\Imap\ImapSettings;

/**
 * Bazowy model skrzynki IMAP paczek (tabela paczki): pola połączenia, hasło szyfrowane castem `encrypted` (APP_KEY)
 * i zawsze ukryte w serializacji, `imapSettings()` dla Contracts\ImapClient. Model paczki dziedziczy po nim, dokłada
 * własne kolumny przez `[...parent::casts(), ...]` i sam rzutuje `encryption` (enum albo tekst — imapSettings()
 * czyta obie postaci). Formularz waliduje Mail\Imap\ImapSettingsRules.
 *
 * @property string $host
 * @property int $port
 * @property string $username
 * @property string $password
 * @property string $folder
 */
abstract class ImapMailbox extends DataModel
{
    public const string HOST = 'host';

    public const string PORT = 'port';

    public const string ENCRYPTION = 'encryption';

    public const string USERNAME = 'username';

    public const string PASSWORD = 'password';

    public const string FOLDER = 'folder';

    public function imapSettings(): ImapSettings
    {
        $encryption = $this->getAttribute(self::ENCRYPTION);

        return new ImapSettings(
            host: $this->host,
            port: $this->port,
            encryption: $encryption instanceof MailEncryption ? $encryption : MailEncryption::tryFrom(is_string($encryption) ? $encryption : ''),
            username: $this->username,
            password: $this->password,
            folder: $this->folder !== '' ? $this->folder : ImapSettings::DEFAULT_FOLDER,
        );
    }

    /**
     * Pola ukryte w serializacji — zawsze z hasłem skrzynki, także gdy model paczki ustawia własne `$hidden`.
     *
     * @return array<int, string>
     */
    public function getHidden(): array
    {
        return array_values(array_unique([...parent::getHidden(), self::PASSWORD]));
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            self::HOST => 'string',
            self::PORT => 'integer',
            self::USERNAME => 'string',
            self::PASSWORD => 'encrypted',
            self::FOLDER => 'string',
        ];
    }
}
