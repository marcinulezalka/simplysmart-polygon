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

namespace Simplysmart\Polygon\Auth\Devices;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;
use Simplysmart\Polygon\Auth\AccountKey;
use Simplysmart\Polygon\Contracts\CurrentZone;
use Simplysmart\Polygon\Contracts\TrustedPeripheralRepository;
use Simplysmart\Polygon\Database\ColumnNames;
use Simplysmart\Polygon\Database\ZoneTables;
use Simplysmart\Polygon\Enums\PeripheralKind;
use Simplysmart\Polygon\Models\Organization;
use Simplysmart\Polygon\Zones\ZoneTable;

/**
 * Urządzenia peryferyjne w tabeli `<strefa>_trusted_peripherals` bieżącej strefy; każdy odczyt łączy stację
 * (`<strefa>_trusted_devices`, tylko aktywne) i konto zgłaszające (`<strefa>_accounts`, jego nazwa).
 */
final readonly class EloquentTrustedPeripheralRepository implements TrustedPeripheralRepository
{
    private const int TOKEN_LENGTH = 40;

    private const int TEXT_LENGTH = 255;

    private const string STATION_NAME = 'station_name';

    private const string ACCOUNT_NAME = 'account_name';

    public function __construct(
        private CurrentZone $zone,
    ) {}

    public function forAccount(int|string $accountId): array
    {
        return $this->records($this->listed()->where($this->column(ZoneTables::ACCOUNT_FOREIGN_KEY), $accountId)->latest($this->column('created_at'))->latest($this->column('id')));
    }

    public function pendingIn(?int $organizationId): array
    {
        $query = $this->listed();
        $query->whereNull($this->column('approved_at'));
        $organization = $this->column(Organization::FOREIGN_KEY);
        $organizationId === null ? $query->whereNull($organization) : $query->where($organization, $organizationId);

        $query->orderBy($this->column('created_at'));
        $query->orderBy($this->column('id'));

        return $this->records($query);
    }

    public function approvedOnStation(string $stationId, PeripheralKind $kind): array
    {
        $query = $this->listed();
        $query->where($this->column(ZoneTables::STATION_FOREIGN_KEY), $stationId);
        $query->where($this->column('kind'), $kind->value);
        $query->whereNotNull($this->column('approved_at'));
        $query->orderBy($this->column('approved_at'));
        $query->orderBy($this->column('id'));

        return $this->records($query);
    }

    public function findByToken(string $token): ?TrustedPeripheralRecord
    {
        return $this->record($this->listed()->where($this->column('token'), $token)->first());
    }

    public function findOnStation(string $stationId, PeripheralKind $kind, ?string $hardwareId, string $name): ?TrustedPeripheralRecord
    {
        $query = $this->listed()
            ->where($this->column(ZoneTables::STATION_FOREIGN_KEY), $stationId)
            ->where($this->column('kind'), $kind->value);
        $kind->detectedByBrowser()
            ? $query->where($this->column('hardware_id'), $hardwareId)
            : $query->where($this->column('name'), Str::limit($name, self::TEXT_LENGTH, ''));

        return $this->record($query->first());
    }

    public function create(
        string $stationId,
        int|string $accountId,
        ?int $organizationId,
        PeripheralKind $kind,
        string $name,
        ?string $hardwareId,
    ): TrustedPeripheralRecord {
        $peripheral = $this->model()->forceFill([
            'token' => Str::random(self::TOKEN_LENGTH),
            ZoneTables::STATION_FOREIGN_KEY => $stationId,
            ZoneTables::ACCOUNT_FOREIGN_KEY => $accountId,
            Organization::FOREIGN_KEY => $organizationId,
            'kind' => $kind,
            'name' => Str::limit($name, self::TEXT_LENGTH, ''),
            'hardware_id' => $kind->detectedByBrowser() ? $hardwareId : null,
            'created_at' => Carbon::now(),
        ]);
        $peripheral->save();

        $id = $peripheral->getKey();

        return (is_string($id) ? $this->record($this->listed()->where($this->column('id'), $id)->first()) : null)
            ?? throw new \LogicException('A saved peripheral of an active station must be readable.');
    }

    public function approve(string $id, int|string $approverId): void
    {
        $this->query()->whereKey($id)->whereNull('approved_at')->update([
            'approved_at' => Carbon::now(),
            ZoneTables::APPROVER_FOREIGN_KEY => $approverId,
        ]);
    }

    public function delete(string $id): void
    {
        $this->query()->whereKey($id)->delete();
    }

    /**
     * @param Builder<TrustedPeripheral> $query
     *
     * @return list<TrustedPeripheralRecord>
     */
    private function records(Builder $query): array
    {
        return array_values(array_filter($query->get()->map($this->record(...))->all()));
    }

    private function record(?TrustedPeripheral $peripheral): ?TrustedPeripheralRecord
    {
        if ($peripheral === null) {
            return null;
        }

        $id = $peripheral->getKey();
        $accountId = AccountKey::from($peripheral->getAttribute(ZoneTables::ACCOUNT_FOREIGN_KEY));
        $kind = $peripheral->getAttribute('kind');
        $organizationId = $peripheral->getAttribute(Organization::FOREIGN_KEY);
        $hardwareId = $peripheral->getAttribute('hardware_id');
        $createdAt = $peripheral->getAttribute('created_at');
        $approvedAt = $peripheral->getAttribute('approved_at');

        if (! is_string($id) || $accountId === null || ! $kind instanceof PeripheralKind || ! $createdAt instanceof CarbonImmutable) {
            return null;
        }

        return new TrustedPeripheralRecord(
            id: $id,
            token: $this->string($peripheral, 'token'),
            stationId: $this->string($peripheral, ZoneTables::STATION_FOREIGN_KEY),
            stationName: $this->string($peripheral, self::STATION_NAME),
            accountId: $accountId,
            accountName: $this->string($peripheral, self::ACCOUNT_NAME),
            organizationId: is_int($organizationId) ? $organizationId : null,
            kind: $kind,
            name: $this->string($peripheral, 'name'),
            hardwareId: is_string($hardwareId) ? $hardwareId : null,
            createdAt: $createdAt,
            approvedAt: $approvedAt instanceof CarbonImmutable ? $approvedAt : null,
        );
    }

    private function string(TrustedPeripheral $peripheral, string $column): string
    {
        $value = $peripheral->getAttribute($column);

        return is_string($value) ? $value : '';
    }

    /**
     * Urządzenia aktywnych stacji z nazwą stacji i konta zgłaszającego.
     *
     * @return Builder<TrustedPeripheral>
     */
    private function listed(): Builder
    {
        $zone = $this->zone->get()->name;
        $peripherals = ZoneTable::TrustedPeripherals->for($zone);
        $stations = ZoneTable::TrustedDevices->for($zone);
        $accounts = ZoneTable::Accounts->for($zone);

        $query = $this->query();
        $query->select($peripherals . '.*')
            ->addSelect([$stations . '.name as ' . self::STATION_NAME, $accounts . '.' . ColumnNames::NAME . ' as ' . self::ACCOUNT_NAME])
            ->join($stations, $stations . '.id', '=', $this->column(ZoneTables::STATION_FOREIGN_KEY))
            ->join($accounts, $accounts . '.id', '=', $this->column(ZoneTables::ACCOUNT_FOREIGN_KEY))
            ->whereNull($stations . '.revoked_at')
            ->where($stations . '.expires_at', '>', Carbon::now());

        return $query;
    }

    private function column(string $column): string
    {
        return ZoneTable::TrustedPeripherals->for($this->zone->get()->name) . '.' . $column;
    }

    private function model(): TrustedPeripheral
    {
        return (new TrustedPeripheral())->setTable(ZoneTable::TrustedPeripherals->for($this->zone->get()->name));
    }

    /**
     * @return Builder<TrustedPeripheral>
     */
    private function query(): Builder
    {
        return $this->model()->newQuery();
    }
}
