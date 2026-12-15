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

namespace Simplysmart\Polygon\Http\Controllers\Account;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Simplysmart\Polygon\Auth\Devices\PeripheralApproval;
use Simplysmart\Polygon\Auth\Devices\RegisterPeripheral;
use Simplysmart\Polygon\Auth\Devices\TrustedPeripheralRecord;
use Simplysmart\Polygon\Contracts\CurrentAccount;
use Simplysmart\Polygon\Contracts\CurrentZone;
use Simplysmart\Polygon\Contracts\TrustedPeripheralRepository;
use Simplysmart\Polygon\Enums\PeripheralKind;
use Simplysmart\Polygon\Http\AccountRoutes;
use Simplysmart\Polygon\Http\SecurityPage;
use Simplysmart\Polygon\Http\StatusMessage;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * Urządzenia peryferyjne stacji (sekcja zaufanych urządzeń strony bezpieczeństwa): zgłoszenie na bieżącej stacji
 * (Auth\Devices\RegisterPeripheral), zatwierdzenie przez konto z PeripheralApproval w organizacji zgłoszenia oraz
 * usunięcie — własnego urządzenia albo, przez zatwierdzającego, urządzenia z jego organizacji (odrzucenie zgłoszenia,
 * cofnięcie zatwierdzenia). Urządzenie spoza tych granic to 404.
 */
final readonly class TrustedPeripheralController
{
    private const int TEXT_LENGTH = 255;

    public function __construct(
        private TrustedPeripheralRepository $peripherals,
        private PeripheralApproval $approval,
        private CurrentZone $zone,
        private CurrentAccount $account,
        private SecurityPage $page,
    ) {}

    public function store(Request $request, RegisterPeripheral $register): RedirectResponse
    {
        $validated = $request->validate([
            RegisterPeripheral::KIND_FIELD => ['required', Rule::enum(PeripheralKind::class)],
            RegisterPeripheral::NAME_FIELD => ['required', 'string', 'max:' . self::TEXT_LENGTH],
            RegisterPeripheral::HARDWARE_FIELD => ['nullable', 'required_if:' . RegisterPeripheral::KIND_FIELD . ',' . PeripheralKind::Camera->value, 'string', 'max:' . self::TEXT_LENGTH],
        ]);
        $kind = PeripheralKind::from($this->string($validated, RegisterPeripheral::KIND_FIELD));
        $hardwareId = $this->string($validated, RegisterPeripheral::HARDWARE_FIELD);

        [, $created] = $register->handle($request, $kind, $this->string($validated, RegisterPeripheral::NAME_FIELD), $hardwareId === '' ? null : $hardwareId);

        return $this->back($created ? 'account.peripherals.reported' : 'account.peripherals.already_reported');
    }

    public function approve(string $peripheral): RedirectResponse
    {
        $record = $this->find($peripheral);

        if (! $this->approval->covers($record)) {
            throw new NotFoundHttpException();
        }

        $this->peripherals->approve($record->id, $this->account->id() ?? throw new AccessDeniedHttpException());

        return $this->back('account.peripherals.approved');
    }

    public function destroy(string $peripheral): RedirectResponse
    {
        $record = $this->find($peripheral);
        $accountId = $this->account->id();

        if (($accountId === null || ! $record->belongsTo($accountId)) && ! $this->approval->covers($record)) {
            throw new NotFoundHttpException();
        }

        $this->peripherals->delete($record->id);

        return $this->back('account.peripherals.removed');
    }

    private function find(string $token): TrustedPeripheralRecord
    {
        return $this->peripherals->findByToken($token) ?? throw new NotFoundHttpException();
    }

    /**
     * @param array<array-key, mixed> $validated
     */
    private function string(array $validated, string $field): string
    {
        $value = $validated[$field] ?? null;

        return is_string($value) ? $value : '';
    }

    private function back(string $message): RedirectResponse
    {
        return $this->page->redirect($this->zone->get(), AccountRoutes::SECTION_DEVICES)->with(StatusMessage::KEY, text($message));
    }
}
