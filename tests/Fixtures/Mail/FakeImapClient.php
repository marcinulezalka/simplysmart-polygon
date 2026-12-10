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

namespace Simplysmart\Polygon\Tests\Fixtures\Mail;

use Carbon\CarbonImmutable;
use Simplysmart\Polygon\Contracts\ImapClient;
use Simplysmart\Polygon\Mail\Imap\ImapMessage;
use Simplysmart\Polygon\Mail\Imap\ImapSettings;
use Simplysmart\Polygon\Mail\Imap\ImapUnavailable;

/**
 * Klient IMAP testów paczek (podmiana Contracts\ImapClient w kontenerze): $mails zwracane przez fetch(), $error
 * zgłaszany jako ImapUnavailable przez check() i fetch(), przeniesione UID-y w $moved, ostatnie ustawienia w
 * $settings.
 */
final class FakeImapClient implements ImapClient
{
    /** @var list<ImapMessage> */
    public array $mails = [];

    public ?string $error = null;

    /** @var array<string, list<int>> */
    public array $moved = [];

    public ?ImapSettings $settings = null;

    public int $fetches = 0;

    public function check(ImapSettings $settings): void
    {
        $this->settings = $settings;

        if ($this->error !== null) {
            throw new ImapUnavailable($this->error);
        }
    }

    public function fetch(ImapSettings $settings, ?CarbonImmutable $since, int $limit, bool $newestFirst = false): array
    {
        $this->check($settings);
        $this->fetches++;

        return array_slice($this->mails, 0, $limit);
    }

    public function move(ImapSettings $settings, array $uids, string $folder): void
    {
        $this->moved[$folder] = [...$this->moved[$folder] ?? [], ...$uids];
    }
}
