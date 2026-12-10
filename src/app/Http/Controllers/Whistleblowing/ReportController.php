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

namespace Simplysmart\Polygon\Http\Controllers\Whistleblowing;

use Illuminate\Contracts\View\Factory as ViewFactory;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Redirector;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Simplysmart\Polygon\Database\ColumnNames;
use Simplysmart\Polygon\Enums\WhistleblowingCategory;
use Simplysmart\Polygon\Localization\PackageText;
use Simplysmart\Polygon\Models\Organization;
use Simplysmart\Polygon\Models\WhistleblowerMessage;
use Simplysmart\Polygon\Models\WhistleblowerReport;
use Simplysmart\Polygon\Whistleblowing\ReportData;
use Simplysmart\Polygon\Whistleblowing\Whistleblowing;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * Publiczny kanał zgłoszeń sygnalistów organizacji (bez logowania, docs/baza-danych.md §25): formularz (także
 * anonimowy), potwierdzenie z kodem sprawy pokazanym raz (z sesji, nie z adresu), a pod kodem sprawy — stan, informacja
 * zwrotna, wiadomości i odpowiedź sygnalisty. Kod przychodzi tylko w treści POST. Organizacja hero i nieaktywna — 404.
 */
final readonly class ReportController
{
    public const string CREATE = 'whistleblowing.create';

    public const string STORE = 'whistleblowing.store';

    public const string SUBMITTED = 'whistleblowing.submitted';

    public const string CASE = 'whistleblowing.case';

    public const string CASE_SHOW = 'whistleblowing.case.show';

    public const string CASE_REPLY = 'whistleblowing.case.reply';

    /** Klucz sesji z kodem sprawy do pokazania raz po zgłoszeniu. */
    public const string CODE_SESSION_KEY = 'polygon.whistleblowing.code';

    public const string CODE = 'code';

    public function __construct(
        private Whistleblowing $whistleblowing,
        private ViewFactory $views,
        private Redirector $redirect,
    ) {}

    public function create(string $organization): View
    {
        return $this->views->make('polygon::whistleblowing.create', [
            'organization' => $this->organization($organization),
            'categories' => WhistleblowingCategory::cases(),
        ]);
    }

    public function store(Request $request, string $organization): RedirectResponse
    {
        $record = $this->organization($organization);
        $data = $request->validate([
            WhistleblowerReport::CATEGORY => ['required', Rule::enum(WhistleblowingCategory::class)],
            WhistleblowerReport::DESCRIPTION => ['required', 'string', 'min:20', 'max:' . WhistleblowerReport::DESCRIPTION_MAX_LENGTH],
            WhistleblowerReport::CONCERNED_PERSON => ['nullable', 'string', 'max:500'],
            WhistleblowerReport::REPORTER_NAME => ['nullable', 'string', 'max:200'],
            WhistleblowerReport::REPORTER_CONTACT => ['nullable', 'string', 'max:500'],
        ]);
        $text = static fn(string $key): ?string => is_string($data[$key] ?? null) && trim($data[$key]) !== '' ? trim($data[$key]) : null;
        [, $code] = $this->whistleblowing->submit($record, new ReportData(
            WhistleblowingCategory::from((string) $text(WhistleblowerReport::CATEGORY)),
            (string) $text(WhistleblowerReport::DESCRIPTION),
            $text(WhistleblowerReport::CONCERNED_PERSON),
            $text(WhistleblowerReport::REPORTER_NAME),
            $text(WhistleblowerReport::REPORTER_CONTACT),
        ));
        $request->session()->flash(self::CODE_SESSION_KEY, $code);

        return $this->redirect->route('polygon.' . self::SUBMITTED, ['organization' => $record->token]);
    }

    public function submitted(Request $request, string $organization): View|RedirectResponse
    {
        $record = $this->organization($organization);
        $code = $request->session()->get(self::CODE_SESSION_KEY);
        if (! is_string($code)) {
            return $this->redirect->route('polygon.' . self::CASE);
        }

        return $this->views->make('polygon::whistleblowing.submitted', ['organization' => $record, 'code' => $code]);
    }

    public function lookup(): View
    {
        return $this->views->make('polygon::whistleblowing.case', ['report' => null, 'code' => null]);
    }

    /**
     * @throws ValidationException gdy kodu nie ma
     */
    public function show(Request $request): View
    {
        [$report, $code] = $this->report($request);

        return $this->views->make('polygon::whistleblowing.case', ['report' => $report, 'code' => $code]);
    }

    /**
     * @throws ValidationException gdy kodu nie ma albo wiadomość jest pusta
     */
    public function reply(Request $request): View
    {
        [$report, $code] = $this->report($request);
        $data = $request->validate([WhistleblowerMessage::BODY => ['required', 'string', 'max:' . WhistleblowerMessage::BODY_MAX_LENGTH]]);
        $body = $data[WhistleblowerMessage::BODY] ?? null;
        $this->whistleblowing->replyAsReporter($report, is_string($body) ? trim($body) : '');

        return $this->views->make('polygon::whistleblowing.case', ['report' => $report->load('messages'), 'code' => $code, 'sent' => true]);
    }

    /**
     * @return array{WhistleblowerReport, string}
     *
     * @throws ValidationException
     */
    private function report(Request $request): array
    {
        $code = $request->input(self::CODE);
        $report = is_string($code) && $code !== '' ? $this->whistleblowing->byCode($code) : null;
        if (! $report instanceof WhistleblowerReport) {
            throw ValidationException::withMessages([self::CODE => PackageText::get('whistleblowing.case.unknown')]);
        }

        return [$report, $code];
    }

    private function organization(string $token): Organization
    {
        $query = Organization::query();
        $query->where(ColumnNames::TOKEN, $token)->where(ColumnNames::IS_ACTIVE, true)->whereKeyNot(Organization::HERO_ID);

        return $query->first() ?? throw new NotFoundHttpException();
    }
}
