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

namespace Simplysmart\Polygon\Queries\EventLog;

use Carbon\CarbonImmutable;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\DatabaseManager;
use Simplysmart\Polygon\Contracts\ZoneRegistry;
use Simplysmart\Polygon\Enums\EventChannel;
use Simplysmart\Polygon\EventLog\EventLog;
use Simplysmart\Polygon\EventLog\Sources\StoredEvents;

/**
 * Zdarzenia kont wszystkich stref (`account_events`) do dziennika w panelu: strona od najnowszych z filtrami strefy,
 * kanału, typu i zakresu dat, z nazwą konta (jednym zapytaniem na strefę) i opisem jak w dzienniku konta. Historia
 * zmian danych (triggery) ma własny odczyt per konto i tu nie trafia.
 */
final readonly class AuditEvents
{
    public function __construct(
        private DatabaseManager $connections,
        private ZoneRegistry $zones,
    ) {}

    /**
     * @return LengthAwarePaginator<int, array{zone: string, account: string, channel: ?EventChannel, type: string, label: string, ip: ?string, at: CarbonImmutable}>
     */
    public function page(AuditFilters $filters, int $perPage): LengthAwarePaginator
    {
        $query = $this->connections->connection()->table(EventLog::TABLE);

        if ($filters->zone !== null) {
            $query->where(EventLog::ZONE, $filters->zone);
        }

        if ($filters->channel !== null) {
            $query->where(EventLog::CHANNEL, $filters->channel->value);
        }

        if ($filters->type !== null) {
            $query->where(EventLog::TYPE, $filters->type);
        }

        if ($filters->from !== null) {
            $query->where(EventLog::CREATED_AT, '>=', $filters->from->startOfDay());
        }

        if ($filters->to !== null) {
            $query->where(EventLog::CREATED_AT, '<=', $filters->to->endOfDay());
        }

        $query->orderByDesc(EventLog::CREATED_AT)->orderByDesc('id');
        $page = $query->paginate($perPage)->withQueryString();
        $rows = [];

        foreach ($page->items() as $row) {
            if (is_object($row)) {
                $rows[] = get_object_vars($row);
            }
        }

        $names = $this->accountNames($rows);
        $entries = [];

        foreach ($rows as $row) {
            $zone = self::string($row[EventLog::ZONE] ?? null);
            $id = self::string($row[EventLog::ACCOUNT_ID] ?? null);
            $type = self::string($row[EventLog::TYPE] ?? null);
            $definition = $this->zones->has($zone) ? $this->zones->get($zone) : $this->zones->get('polygon');
            $ip = $row[EventLog::IP] ?? null;

            $entries[] = [
                'zone' => $zone,
                'account' => $names[$zone][$id] ?? '#' . $id,
                'channel' => EventChannel::tryFrom(self::string($row[EventLog::CHANNEL] ?? null)),
                'type' => $type,
                'label' => StoredEvents::label($definition, $type, $row[EventLog::MESSAGE] ?? null, $row[EventLog::CONTEXT] ?? null),
                'ip' => is_string($ip) ? $ip : null,
                'at' => CarbonImmutable::parse(self::string($row[EventLog::CREATED_AT] ?? null) ?: 'now'),
            ];
        }

        $page->setCollection(collect($entries));

        return $page;
    }

    /**
     * Typy zdarzeń zapisane w dzienniku (do filtra), alfabetycznie.
     *
     * @return list<string>
     */
    public function types(): array
    {
        $types = $this->connections->connection()->table(EventLog::TABLE)->distinct()->orderBy(EventLog::TYPE)->pluck(EventLog::TYPE)->all();

        return array_values(array_filter($types, is_string(...)));
    }

    /**
     * Nazwy kont z wierszy strony: strefa → id → nazwa (także kont usuniętych).
     *
     * @param list<array<array-key, mixed>> $rows
     *
     * @return array<string, array<string, string>>
     */
    private function accountNames(array $rows): array
    {
        $ids = [];

        foreach ($rows as $row) {
            $ids[self::string($row[EventLog::ZONE] ?? null)][] = self::string($row[EventLog::ACCOUNT_ID] ?? null);
        }

        $names = [];

        foreach ($ids as $zone => $accountIds) {
            if (! $this->zones->has($zone) || $this->zones->get($zone)->model === null) {
                continue;
            }

            $model = $this->zones->get($zone)->accountModel();

            foreach ($model::withTrashed()->whereKey(array_unique($accountIds))->get() as $account) {
                $key = $account->getKey();
                $names[$zone][is_int($key) || is_string($key) ? (string) $key : ''] = $account->displayName();
            }
        }

        return $names;
    }

    private static function string(mixed $value): string
    {
        return is_string($value) || is_int($value) ? (string) $value : '';
    }
}
