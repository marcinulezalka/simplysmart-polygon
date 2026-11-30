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

namespace Simplysmart\Polygon\Tests\Security;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Simplysmart\Polygon\Security\PublicHost;
use Simplysmart\Polygon\Tests\Fixtures\Security\FakeHostResolver;

/**
 * Host spoza sieci serwera (Security\PublicHost) — ochrona przed SSRF: adresy wewnętrzne i nazwy na nie wskazujące
 * są odrzucane, publiczne przepuszczane.
 */
final class PublicHostTest extends TestCase
{
    private const string PUBLIC_NAME = 'imap.example.com';

    /**
     * @return iterable<string, array{string}>
     */
    public static function internalHosts(): iterable
    {
        yield 'loopback IPv4' => ['127.0.0.1'];
        yield 'loopback IPv6' => ['::1'];
        yield 'loopback IPv6 w nawiasach' => ['[::1]'];
        yield 'sieć prywatna 10/8' => ['10.0.0.5'];
        yield 'sieć prywatna 172.16/12' => ['172.20.1.1'];
        yield 'sieć prywatna 192.168/16' => ['192.168.1.10'];
        yield 'link-local (metadane chmury)' => ['169.254.169.254'];
        yield 'CGNAT' => ['100.64.0.1'];
        yield 'adres zerowy' => ['0.0.0.0'];
        yield 'IPv6 ULA' => ['fd00::1'];
        yield 'nazwa na loopback' => ['localhost'];
        yield 'nazwa na sieć prywatną' => ['intranet.example.com'];
        yield 'nazwa z jednym adresem wewnętrznym' => ['mixed.example.com'];
        yield 'nazwa, która się nie rozwiązuje' => ['missing.example.com'];
        yield 'pusta' => [' '];
    }

    #[Test]
    #[DataProvider('internalHosts')]
    public function internal_hosts_are_refused(string $host): void
    {
        $this->assertFalse($this->hosts()->allows($host));
    }

    #[Test]
    public function public_addresses_and_names_are_allowed(): void
    {
        $hosts = $this->hosts();

        $this->assertTrue($hosts->allows(FakeHostResolver::PUBLIC_ADDRESS));
        $this->assertTrue($hosts->allows('2606:4700:4700::1111'));
        $this->assertTrue($hosts->allows(self::PUBLIC_NAME));
    }

    private function hosts(): PublicHost
    {
        return new PublicHost(new FakeHostResolver([
            self::PUBLIC_NAME => [FakeHostResolver::PUBLIC_ADDRESS],
            'localhost' => ['127.0.0.1', '::1'],
            'intranet.example.com' => ['10.1.2.3'],
            'mixed.example.com' => [FakeHostResolver::PUBLIC_ADDRESS, '192.168.0.1'],
        ]));
    }
}
