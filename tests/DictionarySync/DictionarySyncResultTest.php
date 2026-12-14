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

namespace Simplysmart\Polygon\Tests\DictionarySync;

use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Simplysmart\Polygon\DictionarySync\DictionarySyncResult;

/**
 * Wynik synchronizacji słownika: łączenie części (plus()), dopisanie wycofań i odczyt zapisanego wyniku.
 */
final class DictionarySyncResultTest extends TestCase
{
    #[Test]
    public function parts_add_up_and_withdrawals_are_appended(): void
    {
        $products = new DictionarySyncResult(added: 3, updated: 1, deactivated: 0, total: 5);
        $packages = new DictionarySyncResult(added: 4, updated: 2, deactivated: 1, total: 8);

        $result = $products->plus($packages)->withDeactivated(2);

        $this->assertSame(['added' => 7, 'updated' => 3, 'deactivated' => 3, 'total' => 13], $result->toArray());
        $this->assertSame(['added' => 0, 'updated' => 0, 'deactivated' => 0, 'total' => 0], DictionarySyncResult::empty()->toArray());
    }

    #[Test]
    public function a_saved_result_round_trips_and_invalid_values_count_as_zero(): void
    {
        $result = new DictionarySyncResult(1, 2, 3, 6);

        $this->assertEquals($result, DictionarySyncResult::fromArray($result->toArray()));
        $this->assertSame(['added' => 0, 'updated' => 0, 'deactivated' => 0, 'total' => 4], DictionarySyncResult::fromArray(['added' => '5', 'updated' => -1, 'total' => 4])->toArray());
        $this->assertEquals(DictionarySyncResult::empty(), DictionarySyncResult::fromArray(null));
    }
}
