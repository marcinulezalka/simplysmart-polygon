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
use Simplysmart\Polygon\Auth\AccountKey;
use Simplysmart\Polygon\Contracts\CurrentAccount;
use Simplysmart\Polygon\DictionaryUpdates\DictionaryUpdateRejected;
use Simplysmart\Polygon\DictionaryUpdates\DictionaryUpdateRequests;
use Simplysmart\Polygon\Http\StatusMessage;
use Simplysmart\Polygon\Localization\PackageText;
use Simplysmart\Polygon\Panel\PanelScreen;
use Simplysmart\Polygon\Queries\DictionaryUpdates\DictionaryUpdateRequestList;
use Simplysmart\Polygon\Zones\PolygonPermission;

/**
 * Sekcja „Prośby o aktualizację” panelu (`dictionaries.view`): ostatnie prośby stref o aktualizację słowników (czekające
 * na górze) z ich stanem i wynikiem; zatwierdzenie (zadanie aktualizacji w kolejce) albo odrzucenie
 * (`dictionaries.manage`). Prośba z adresu po tokenie; rozstrzygnięta albo nieznana — komunikat albo 404.
 */
final readonly class DictionaryUpdateController
{
    public const string INDEX = 'dictionary-updates.index';

    public function __construct(
        private PanelScreen $screen,
        private DictionaryUpdateRequestList $requests,
        private DictionaryUpdateRequests $updates,
        private CurrentAccount $account,
        private ViewFactory $views,
        private Redirector $redirect,
    ) {}

    public function index(Request $request): View
    {
        return $this->views->make('polygon::panel.dictionary-updates', [
            ...$this->screen->data($request),
            'requests' => $this->requests->recent(),
            'canManage' => $this->screen->can(PolygonPermission::DictionariesManage),
        ]);
    }

    public function approve(string $dictionaryRequest): RedirectResponse
    {
        return $this->decide($dictionaryRequest, true);
    }

    public function reject(string $dictionaryRequest): RedirectResponse
    {
        return $this->decide($dictionaryRequest, false);
    }

    private function decide(string $token, bool $approve): RedirectResponse
    {
        $request = $this->requests->find($token) ?? abort(404);
        $admin = AccountKey::of($this->account->require());
        $back = $this->redirect->route($this->screen->route(self::INDEX));

        try {
            $approve ? $this->updates->approve($request, $admin) : $this->updates->reject($request, $admin);
        } catch (DictionaryUpdateRejected) {
            return $back->withErrors(['request' => PackageText::get('panel.dictionary_updates.already_decided')]);
        }

        return $back->with(StatusMessage::KEY, PackageText::get('panel.dictionary_updates.' . ($approve ? 'approved' : 'rejected'), ['dictionary' => $request->name]));
    }
}
