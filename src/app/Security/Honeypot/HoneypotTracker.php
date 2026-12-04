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

namespace Simplysmart\Polygon\Security\Honeypot;

use Illuminate\Contracts\Cache\Repository as Cache;
use Illuminate\Contracts\Config\Repository as Config;
use Illuminate\Http\Request;
use Illuminate\Log\LogManager;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;
use Simplysmart\Polygon\Support\PolygonConfig;

/**
 * Zapisuje trafienie w pułapkę (dziennik `polygon.honeypot.log_channel`: rodzaj pułapki, IP, ścieżka, user agent, podany
 * login; z hasła tylko długość) i banuje adres (IpBans): od razu przy POST na pułapkę albo wypełnionym ukrytym polu, przy
 * GET dopiero po `get_hits_threshold` wejściach w `get_hits_window_minutes` (przypadkowy człowiek nie traci dostępu).
 */
final readonly class HoneypotTracker
{
    private const int TEXT_LENGTH = 255;

    private const int USERNAME_LENGTH = 64;

    /** Pola loginu w typowych formularzach, które sprawdzają boty. */
    private const array USERNAME_FIELDS = ['log', 'username', 'email', 'user'];

    /** Pola hasła — zapisywana jest tylko długość. */
    private const array PASSWORD_FIELDS = ['pwd', 'password', 'pin'];

    public function __construct(
        private IpBans $bans,
        private Cache $cache,
        private Config $config,
        private LogManager $logs,
    ) {}

    public function record(Request $request, HoneypotTrap $trap): void
    {
        $ip = (string) $request->ip();
        $channel = $this->config->get(PolygonConfig::HONEYPOT_LOG_CHANNEL);
        $log = $this->logs->channel(is_string($channel) && $channel !== '' ? $channel : null);

        $log->info('honeypot hit', [
            'trap' => $trap->value,
            'ip' => $ip,
            'method' => $request->method(),
            'path' => '/' . ltrim($request->path(), '/'),
            'user_agent' => Str::limit((string) $request->userAgent(), self::TEXT_LENGTH, ''),
            'username' => $this->username($request),
            'password_length' => $this->passwordLength($request),
        ]);

        if (! $trap->bansImmediately() && $this->hits($ip) < $this->integer(PolygonConfig::HONEYPOT_GET_HITS_THRESHOLD)) {
            return;
        }

        $until = $this->bans->ban($ip);

        if ($until !== null) {
            $log->warning('honeypot ban', ['ip' => $ip, 'until' => $until->toIso8601String()]);
        }
    }

    private function hits(string $ip): int
    {
        $key = IpBans::key('hits', $ip);
        $this->cache->add($key, 0, Carbon::now()->addMinutes($this->integer(PolygonConfig::HONEYPOT_GET_HITS_WINDOW)));
        $hits = $this->cache->increment($key);

        return is_int($hits) ? $hits : 0;
    }

    private function username(Request $request): ?string
    {
        foreach (self::USERNAME_FIELDS as $field) {
            $value = $request->input($field);

            if (is_string($value)) {
                return Str::limit($value, self::USERNAME_LENGTH, '');
            }
        }

        return null;
    }

    private function passwordLength(Request $request): ?int
    {
        foreach (self::PASSWORD_FIELDS as $field) {
            $value = $request->input($field);

            if (is_string($value)) {
                return mb_strlen($value);
            }
        }

        return null;
    }

    private function integer(string $key): int
    {
        $value = $this->config->get($key);

        return is_numeric($value) ? (int) $value : 0;
    }
}
