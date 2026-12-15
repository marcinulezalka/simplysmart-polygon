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

namespace Simplysmart\Polygon\Database;

use Illuminate\Database\DatabaseManager;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Schema\Builder;
use Simplysmart\Polygon\Auth\AccountColumns;
use Simplysmart\Polygon\Models\Organization;
use Simplysmart\Polygon\Zones\ZoneTable;

/**
 * Schemat tabel strefy z logowaniem (konta, kody logowania, sesje, zaufane urządzenia i ich urządzenia
 * peryferyjne), jednakowy dla każdej strefy.
 *
 * Migracja strefy: `app(ZoneTables::class)->create('shop')` w up() i `->drop('shop')` w down().
 * Konta mają pełny standard tabel danych: kolumny Columns::base()/closing() (soft delete, checksum,
 * `json_default_settings`, `json_tags`), historię `<strefa>_accounts_history` i pulę id (od 1000).
 * E-mail, IP i user agent są szyfrowane (RODO); konto wyszukuje się po `email_hash`.
 */
final readonly class ZoneTables
{
    public const string ACCOUNT_FOREIGN_KEY = 'account_id';

    /** Stacja (zaufane urządzenie) urządzenia peryferyjnego. */
    public const string STATION_FOREIGN_KEY = 'trusted_device_id';

    /** Konto, które zatwierdziło urządzenie peryferyjne. */
    public const string APPROVER_FOREIGN_KEY = 'approved_by';

    /** Krótka nazwa indeksu zgłoszeń do zatwierdzenia: domyślna (`…_organization_id_approved_at_index`) przekracza
     * 64 znaki MySQL przy dłuższej nazwie strefy (np. `board_client`). */
    private const string APPROVAL_INDEX_SUFFIX = '_approval_index';

    public function __construct(
        private DatabaseManager $connections,
        private History $history,
        private IdSlots $idSlots,
    ) {}

    public function create(string $zone): void
    {
        $schema = $this->schema();

        $accounts = ZoneTable::Accounts->for($zone);
        $schema->create($accounts, static function (Blueprint $table): void {
            self::accountColumns($table);
        });
        $this->history->create($accounts);
        $this->idSlots->reserve($accounts);

        $schema->create(ZoneTable::LoginChallenges->for($zone), static function (Blueprint $table) use ($zone): void {
            self::loginChallengeColumns($table, ZoneTable::Accounts->for($zone));
        });

        $schema->create(ZoneTable::Sessions->for($zone), static function (Blueprint $table): void {
            self::sessionColumns($table);
        });

        $schema->create(ZoneTable::TrustedDevices->for($zone), static function (Blueprint $table) use ($zone): void {
            self::trustedDeviceColumns($table, ZoneTable::Accounts->for($zone));
        });

        $this->createPeripherals($zone);
    }

    /**
     * Tabela urządzeń peryferyjnych stacji strefy (`<strefa>_trusted_peripherals`); create() tworzy ją razem z resztą,
     * a strefom sprzed jej wprowadzenia dodaje ją migracja polygonu `create_zone_trusted_peripherals_tables`.
     */
    public function createPeripherals(string $zone): void
    {
        $this->schema()->create(ZoneTable::TrustedPeripherals->for($zone), static function (Blueprint $table) use ($zone): void {
            self::trustedPeripheralColumns($table, ZoneTable::Accounts->for($zone), ZoneTable::TrustedDevices->for($zone));
        });
    }

    public function drop(string $zone): void
    {
        $schema = $this->schema();

        $schema->dropIfExists(ZoneTable::TrustedPeripherals->for($zone));
        $schema->dropIfExists(ZoneTable::TrustedDevices->for($zone));
        $schema->dropIfExists(ZoneTable::Sessions->for($zone));
        $schema->dropIfExists(ZoneTable::LoginChallenges->for($zone));

        if ($schema->hasTable(ZoneTable::Accounts->for($zone))) {
            $this->history->drop(ZoneTable::Accounts->for($zone));
        }

        $schema->dropIfExists(ZoneTable::Accounts->for($zone));
    }

    /**
     * Kolumny standardowe (Columns::base(), Columns::closing()) wokół kolumn logowania; `name` to imię
     * i nazwisko właściciela, `is_active` włącza logowanie (nowe konto domyślnie wyłączone).
     */
    public static function accountColumns(Blueprint $table): void
    {
        Columns::base($table);
        $table->text(AccountColumns::EMAIL);
        $table->string(AccountColumns::EMAIL_HASH, 64)->unique();
        $table->string(AccountColumns::PIN_HASH)->nullable();
        $table->timestamp(AccountColumns::PIN_SET_AT)->nullable();
        $table->unsignedSmallInteger(AccountColumns::PIN_FAILED_ATTEMPTS)->default(0);
        $table->unsignedTinyInteger(AccountColumns::LOCK_LEVEL)->default(0);
        $table->timestamp(AccountColumns::LOCKED_UNTIL)->nullable();
        $table->unsignedInteger(AccountColumns::AUTH_EPOCH)->default(0);
        $table->timestamp(AccountColumns::LAST_LOGIN_AT)->nullable();
        $table->text(AccountColumns::LAST_LOGIN_IP)->nullable();
        self::recoveryEmailColumns($table);
        Columns::closing($table);
    }

    /**
     * Zapasowy adres e-mail konta (szyfrowany jak główny) i czas jego potwierdzenia.
     */
    public static function recoveryEmailColumns(Blueprint $table): void
    {
        $table->text(AccountColumns::RECOVERY_EMAIL)->nullable();
        $table->timestamp(AccountColumns::RECOVERY_EMAIL_SET_AT)->nullable();
    }

    public static function loginChallengeColumns(Blueprint $table, string $accountsTable): void
    {
        $table->ulid('id')->primary();
        $table->foreignId(self::ACCOUNT_FOREIGN_KEY)->constrained($accountsTable)->cascadeOnDelete();
        $table->string('code_hash', 64);
        $table->unsignedTinyInteger('attempts')->default(0);
        $table->timestamp('expires_at');
        $table->timestamp('verified_at')->nullable();
        $table->timestamp('consumed_at')->nullable();
        $table->text('ip')->nullable();
        $table->text('user_agent')->nullable();
        $table->timestamp('created_at')->nullable();
        $table->index([self::ACCOUNT_FOREIGN_KEY, 'created_at']);
    }

    /**
     * Zaufane urządzenia konta: `token` to klucz w URL, `selector` wyszukuje urządzenie po ciasteczku,
     * a z części tajnej (validator) w bazie jest tylko HMAC. IP i user agent są szyfrowane.
     */
    public static function trustedDeviceColumns(Blueprint $table, string $accountsTable): void
    {
        $table->ulid('id')->primary();
        $table->string('token', 64)->unique();
        $table->foreignId(self::ACCOUNT_FOREIGN_KEY)->constrained($accountsTable)->cascadeOnDelete();
        $table->string('selector', 32)->unique();
        $table->string('validator_hash', 64);
        $table->string('name');
        $table->text('ip')->nullable();
        $table->text('user_agent')->nullable();
        $table->timestamp('created_at')->nullable();
        $table->timestamp('last_used_at')->nullable();
        $table->timestamp('expires_at');
        $table->timestamp('revoked_at')->nullable();
        $table->index([self::ACCOUNT_FOREIGN_KEY, 'revoked_at']);
    }

    /**
     * Urządzenia peryferyjne (kamera, skaner, drukarka) zaufanego urządzenia — stacji: `token` to klucz w URL,
     * `account_id` zgłosił urządzenie, `organization_id` to organizacja kontekstu zgłoszenia (w niej zatwierdza
     * konto z uprawnieniem `peripherals.approve`; null — konto bez organizacji), `hardware_id` to identyfikator
     * kamery z przeglądarki (`MediaDeviceInfo.deviceId`), `approved_at`/`approved_by` — zatwierdzenie. Odwołanie
     * lub usunięcie stacji usuwa jej urządzenia (cascade).
     */
    public static function trustedPeripheralColumns(Blueprint $table, string $accountsTable, string $devicesTable): void
    {
        $table->ulid('id')->primary();
        $table->string('token', 64)->unique();
        $table->foreignUlid(self::STATION_FOREIGN_KEY)->constrained($devicesTable)->cascadeOnDelete();
        $table->foreignId(self::ACCOUNT_FOREIGN_KEY)->constrained($accountsTable)->cascadeOnDelete();
        $table->unsignedBigInteger(Organization::FOREIGN_KEY)->nullable();
        $table->string('kind', 16);
        $table->string('name');
        $table->string('hardware_id')->nullable();
        $table->timestamp('created_at')->nullable();
        $table->timestamp('approved_at')->nullable();
        $table->foreignId(self::APPROVER_FOREIGN_KEY)->nullable()->constrained($accountsTable)->nullOnDelete();
        $table->index([Organization::FOREIGN_KEY, 'approved_at'], $table->getTable() . self::APPROVAL_INDEX_SUFFIX);
    }

    /**
     * Kolumny sterownika sesji `database` (jak stockowa tabela `sessions`).
     */
    public static function sessionColumns(Blueprint $table): void
    {
        $table->string('id')->primary();
        $table->foreignId('user_id')->nullable()->index();
        $table->string('ip_address', 45)->nullable();
        $table->text('user_agent')->nullable();
        $table->longText('payload');
        $table->integer('last_activity')->index();
    }

    private function schema(): Builder
    {
        return $this->connections->connection()->getSchemaBuilder();
    }
}
