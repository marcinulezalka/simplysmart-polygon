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

namespace Simplysmart\Polygon\DictionarySync;

use Simplysmart\Polygon\Enums\DictionarySyncStatus;
use Simplysmart\Polygon\Localization\PackageText;
use Simplysmart\Polygon\Models\DictionarySync;

/**
 * Tekst wyniku synchronizacji dla człowieka (podsumowanie prośby, komunikat panelu) — w bieżącym języku; słowniki
 * zwracają tylko DictionarySyncResult.
 */
final class DictionarySyncSummary
{
    public static function of(DictionarySyncResult $result): string
    {
        return PackageText::get('dictionary_sync.summary', $result->toArray());
    }

    /**
     * Podsumowanie przebiegu: wynik po zakończeniu, błąd po niepowodzeniu, „trwa” w trakcie.
     */
    public static function ofSync(DictionarySync $sync): string
    {
        return self::describe($sync->status, DictionarySyncResult::fromArray($sync->result), $sync->error);
    }

    public static function describe(DictionarySyncStatus $status, DictionarySyncResult $result, ?string $error): string
    {
        return match ($status) {
            DictionarySyncStatus::Completed => self::of($result),
            DictionarySyncStatus::Failed => (string) $error,
            DictionarySyncStatus::Running => $status->label(),
        };
    }
}
