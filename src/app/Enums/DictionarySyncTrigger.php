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

namespace Simplysmart\Polygon\Enums;

use Simplysmart\Polygon\Contracts\HasLabel;
use Simplysmart\Polygon\Localization\PackageText;

/**
 * Kto uruchomił przebieg synchronizacji słownika (`dictionary_syncs.trigger`): konto strefy wprost (Zone), konto
 * panelu administratora (Admin), harmonogram albo komenda (Schedule), zatwierdzona prośba strefy (Request).
 * Etykieta służy za opis inicjatora, gdy przebieg nie ma konta.
 */
enum DictionarySyncTrigger: string implements HasLabel
{
    case Zone = 'zone';
    case Admin = 'admin';
    case Schedule = 'schedule';
    case Request = 'request';

    public function label(): string
    {
        return PackageText::get('enums.dictionary_sync_trigger.' . $this->value);
    }
}
