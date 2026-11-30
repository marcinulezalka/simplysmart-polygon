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
 * Host spoza sieci serwera — ochrona przed SSRF, gdy użytkownik podaje host, z którym łączy się serwer (np. własna
 * skrzynka IMAP/SMTP): adres IP albo nazwa, której każdy adres jest publiczny (FILTER_FLAG_GLOBAL_RANGE — bez
 * loopback, sieci prywatnych, link-local, CGNAT i zakresów zastrzeżonych). Nazwa bez adresów nie jest publiczna.
 * Sprawdzaj przy zapisie (Rules\PublicHost) i jeszcze raz tuż przed połączeniem — DNS mógł się zmienić.
 */
final readonly class PublicHost
{
    public function __construct(
        private HostResolver $resolver,
    ) {}

    public function allows(string $host): bool
    {
        $host = trim($host, " \t\n\r\0\x0B[]");

        if ($host === '') {
            return false;
        }

        $addresses = filter_var($host, FILTER_VALIDATE_IP) !== false ? [$host] : $this->resolver->addresses($host);

        if ($addresses === []) {
            return false;
        }

        foreach ($addresses as $address) {
            if (filter_var($address, FILTER_VALIDATE_IP, FILTER_FLAG_GLOBAL_RANGE) === false) {
                return false;
            }
        }

        return true;
    }
}
