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

namespace Simplysmart\Polygon\Tests\Fixtures\Security;

use Simplysmart\Polygon\Contracts\HostResolver;

/**
 * Resolver hostów testów: stałe adresy nazw bez zapytań DNS (Contracts\HostResolver); nazwa spoza mapy się nie rozwiązuje.
 */
final readonly class FakeHostResolver implements HostResolver
{
    /** Adres publiczny (TEST-NET nie jest globalny, więc adres z prawdziwej puli) dla nazw testowych skrzynek. */
    public const string PUBLIC_ADDRESS = '93.184.215.14';

    /**
     * @param array<string, list<string>> $addresses
     */
    public function __construct(
        private array $addresses = [],
    ) {}

    /**
     * Każda podana nazwa z adresem publicznym PUBLIC_ADDRESS.
     */
    public static function publicHosts(string ...$hosts): self
    {
        return new self(array_fill_keys($hosts, [self::PUBLIC_ADDRESS]));
    }

    public function addresses(string $host): array
    {
        return $this->addresses[$host] ?? [];
    }
}
