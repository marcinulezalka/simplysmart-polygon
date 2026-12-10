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

namespace Simplysmart\Polygon\Contracts;

use Carbon\CarbonImmutable;
use Simplysmart\Polygon\Mail\Imap\ImapMessage;
use Simplysmart\Polygon\Mail\Imap\ImapSettings;
use Simplysmart\Polygon\Mail\Imap\ImapUnavailable;

/**
 * Odbiór poczty IMAP dla paczek (skrzynki organizacji, kont stref): jedno połączenie na wywołanie, zawsze szyfrowane
 * z weryfikacją certyfikatu, tylko do hostów publicznych. Implementacja: Mail\Imap\ImapEngineClient.
 */
interface ImapClient
{
    /**
     * Sprawdza logowanie i istnienie katalogu.
     *
     * @throws ImapUnavailable
     */
    public function check(ImapSettings $settings): void;

    /**
     * Wiadomości katalogu bez oznaczania ich jako przeczytane: od $since (null — wszystkie), najwyżej $limit,
     * od najstarszej albo — przy $newestFirst — od najnowszej.
     *
     * @return list<ImapMessage>
     *
     * @throws ImapUnavailable
     */
    public function fetch(ImapSettings $settings, ?CarbonImmutable $since, int $limit, bool $newestFirst = false): array;

    /**
     * Przenosi wiadomości (UID z ImapMessage::$uid) z katalogu ustawień do $folder (tworzy go, gdy go nie ma) —
     * archiwizacja przetworzonej poczty, żeby skrzynka nie trzymała drugiej kopii.
     *
     * @param list<int> $uids
     *
     * @throws ImapUnavailable
     */
    public function move(ImapSettings $settings, array $uids, string $folder): void;
}
