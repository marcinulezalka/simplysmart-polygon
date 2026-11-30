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

namespace Simplysmart\Polygon\Security;

use Simplysmart\Polygon\Contracts\HostResolver;

/**
 * Adresy hosta z resolvera systemu: IPv4 przez gethostbynamel() (z /etc/hosts), IPv6 z rekordów AAAA.
 */
final readonly class SystemHostResolver implements HostResolver
{
    private const string IPV6 = 'ipv6';

    public function addresses(string $host): array
    {
        $ipv4 = gethostbynamel($host);
        $records = @dns_get_record($host, DNS_AAAA);
        $ipv6 = is_array($records) ? array_map(static fn(array $record): string => is_string($record[self::IPV6] ?? null) ? $record[self::IPV6] : '', $records) : [];

        return array_values(array_filter([...($ipv4 === false ? [] : $ipv4), ...$ipv6], static fn(string $address): bool => $address !== ''));
    }
}
