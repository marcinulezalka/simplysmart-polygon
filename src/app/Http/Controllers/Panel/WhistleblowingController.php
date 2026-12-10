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

namespace Simplysmart\Polygon\Http\Controllers\Panel;

use Illuminate\Contracts\View\Factory as ViewFactory;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Redirector;
use Simplysmart\Polygon\Contracts\CurrentAccount;
use Simplysmart\Polygon\Contracts\CurrentOrganization;
use Simplysmart\Polygon\Database\ColumnNames;
use Simplysmart\Polygon\Http\StatusMessage;
use Simplysmart\Polygon\Localization\PackageText;
use Simplysmart\Polygon\Models\Organization;
use Simplysmart\Polygon\Models\WhistleblowerReport;
use Simplysmart\Polygon\Panel\PanelScreen;
use Simplysmart\Polygon\Whistleblowing\Whistleblowing;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * Sekcja „Zgłoszenia sygnalistów” panelu (`whistleblowing.manage`, docs/baza-danych.md §25): rejestr zgłoszeń
 * wewnętrznych bieżącej organizacji z terminami potwierdzenia i informacji zwrotnej oraz karta zgłoszenia z treścią,
 * danymi stron, wiadomościami i działaniami (potwierdzenie, wiadomość do sygnalisty, opis działań następczych,
 * zamknięcie z informacją zwrotną). Poufność: oprócz uprawnienia konto musi mieć w organizacji rolę
 * `whistleblowing` — role z wszystkimi uprawnieniami (właściciel, hero) rejestru nie widzą.
 */
final readonly class WhistleblowingController
{
    public const string INDEX = 'whistleblowing.index';

    public const string SHOW = 'whistleblowing.show';

    public const string ROLE = 'whistleblowing';

    public const int PER_PAGE = 50;

    public function __construct(
        private PanelScreen $screen,
        private CurrentAccount $account,
        private CurrentOrganization $organization,
        private Whistleblowing $whistleblowing,
        private ViewFactory $views,
        private Redirector $redirect,
    ) {}

    public function index(Request $request): View
    {
        $query = WhistleblowerReport::query();
        $query->where(Organization::FOREIGN_KEY, $this->organizationId())->orderByDesc(WhistleblowerReport::RECEIVED_AT);

        return $this->views->make('polygon::panel.whistleblowing.index', [
            ...$this->screen->data($request),
            'reports' => $query->paginate(self::PER_PAGE),
        ]);
    }

    public function show(Request $request, string $report): View
    {
        return $this->views->make('polygon::panel.whistleblowing.show', [
            ...$this->screen->data($request),
            'report' => $this->find($report),
        ]);
    }

    public function update(Request $request, string $report): RedirectResponse
    {
        $record = $this->find($report);
        $action = $request->string('action')->toString();
        $validated = $request->validate(['text' => [$action === 'acknowledge' ? 'nullable' : 'required', 'string', 'max:' . WhistleblowerReport::DESCRIPTION_MAX_LENGTH]]);
        $text = is_string($validated['text'] ?? null) ? trim($validated['text']) : '';
        match ($action) {
            'acknowledge' => $this->whistleblowing->acknowledge($record),
            'message' => $this->whistleblowing->replyAsHandler($record, $text),
            'follow_up' => $this->whistleblowing->followUp($record, $text),
            'close' => $this->whistleblowing->close($record, $text),
            default => throw new NotFoundHttpException(),
        };

        return $this->redirect->route('polygon.' . self::SHOW, ['report' => $record->token])
            ->with(StatusMessage::KEY, PackageText::get('panel.whistleblowing.saved', ['number' => $record->name]));
    }

    private function find(string $token): WhistleblowerReport
    {
        $query = WhistleblowerReport::query();
        $query->with('messages')->where(Organization::FOREIGN_KEY, $this->organizationId())->where(ColumnNames::TOKEN, $token);

        return $query->first() ?? throw new NotFoundHttpException();
    }

    private function organizationId(): int
    {
        $id = $this->organization->id();
        if ($id === null || $id === Organization::HERO_ID || ! $this->account->require()->hasRole(self::ROLE)) {
            throw new AccessDeniedHttpException();
        }

        return $id;
    }
}
