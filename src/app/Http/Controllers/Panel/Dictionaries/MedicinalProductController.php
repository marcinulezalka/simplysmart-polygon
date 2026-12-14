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

namespace Simplysmart\Polygon\Http\Controllers\Panel\Dictionaries;

use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Simplysmart\Polygon\Auth\AccountKey;
use Simplysmart\Polygon\Contracts\CurrentAccount;
use Simplysmart\Polygon\Contracts\CurrentZone;
use Simplysmart\Polygon\DictionarySync\DictionarySyncBusy;
use Simplysmart\Polygon\DictionarySync\DictionarySyncs;
use Simplysmart\Polygon\Enums\DictionarySyncTrigger;
use Simplysmart\Polygon\Http\StatusMessage;
use Simplysmart\Polygon\Localization\PackageText;
use Simplysmart\Polygon\MedicinalProducts\MedicinalProductsUpdater;
use Simplysmart\Polygon\Panel\DictionaryTab;
use Simplysmart\Polygon\Queries\Dictionaries\MedicinalProductList;
use Simplysmart\Polygon\Queries\DictionarySyncs\LatestDictionarySync;

/**
 * Zakładka „Leki (RPL)” słowników panelu: lista Rejestru Produktów Leczniczych z wyszukiwaniem (`q` — nazwa, substancja,
 * ATC, GTIN) i filtrem stanu (`state`), stan ostatniej synchronizacji (`dictionaries.view`); „Synchronizuj teraz” —
 * przebieg „administrator” do kolejki (`dictionaries.manage`).
 */
final readonly class MedicinalProductController
{
    public const int PER_PAGE = 50;

    public function __construct(
        private DictionaryScreen $screen,
    ) {}

    public function index(Request $request, MedicinalProductList $products, LatestDictionarySync $latest): View
    {
        $search = $request->string('q')->trim()->limit(100, '')->toString();
        $state = $request->string('state')->toString();
        $state = in_array($state, [MedicinalProductList::ACTIVE, MedicinalProductList::WITHDRAWN], true) ? $state : null;

        return $this->screen->show($request, DictionaryTab::MedicinalProducts, [
            'search' => $search,
            'state' => $state,
            'products' => $products->page($search, $state, self::PER_PAGE),
            'activeCount' => $products->activeCount(),
            'sync' => $latest->for(MedicinalProductsUpdater::KEY),
        ]);
    }

    public function sync(DictionarySyncs $syncs, CurrentAccount $account, CurrentZone $zone): RedirectResponse
    {
        $back = $this->screen->back(DictionaryTab::MedicinalProducts);

        try {
            $syncs->start(MedicinalProductsUpdater::KEY, DictionarySyncTrigger::Admin, $zone->get()->name, AccountKey::of($account->require()));
        } catch (DictionarySyncBusy) {
            return $back->withErrors(['sync' => PackageText::get('dictionary_sync.busy')]);
        }

        return $back->with(StatusMessage::KEY, PackageText::get('dictionary_sync.started'));
    }
}
