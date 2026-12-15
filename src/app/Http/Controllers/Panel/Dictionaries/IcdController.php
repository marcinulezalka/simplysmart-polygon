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
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use RuntimeException;
use Simplysmart\Polygon\Auth\AccountKey;
use Simplysmart\Polygon\Contracts\CurrentAccount;
use Simplysmart\Polygon\Contracts\CurrentZone;
use Simplysmart\Polygon\DictionarySync\DictionarySyncBusy;
use Simplysmart\Polygon\DictionarySync\DictionarySyncs;
use Simplysmart\Polygon\DictionarySync\DictionarySyncSummary;
use Simplysmart\Polygon\Enums\DictionarySyncTrigger;
use Simplysmart\Polygon\Http\StatusMessage;
use Simplysmart\Polygon\Icd\IcdArchive;
use Simplysmart\Polygon\Icd\IcdImporter;
use Simplysmart\Polygon\Icd\IcdUpdater;
use Simplysmart\Polygon\Localization\PackageText;
use Simplysmart\Polygon\Panel\DictionaryTab;
use Simplysmart\Polygon\Queries\Dictionaries\IcdCodeList;
use Simplysmart\Polygon\Queries\DictionarySyncs\LatestDictionarySync;

/**
 * Zakładka „ICD-10” słowników panelu: lista słownika z wyszukiwaniem (`q` — kod albo nazwa) i filtrem stanu
 * (`state`), stan ostatniej synchronizacji (`dictionaries.view`); „Synchronizuj teraz” — przebieg „administrator” do
 * kolejki (Icd\IcdUpdater — FHIR, a gdy niedostępny, plik wyszukiwarki RSK3), „Sprawdź połączenie z API” — szybki
 * test FHIR bez kolejki (Icd\IcdUpdater::probe()), import pliku (ZIP albo XML eksportu wyszukiwarki RSK3 Centrum
 * e-Zdrowia, albo własny CSV — rozpoznane przez Icd\IcdImporter po zawartości; dodaje i zmienia, niczego nie
 * wycofuje) — wszystkie `dictionaries.manage`. Plik z udanego importu zostaje w Icd\IcdArchive (żeby dało się
 * później sprawdzić, co dokładnie trafiło do bazy).
 */
final readonly class IcdController
{
    public const int PER_PAGE = 50;

    /** Największy plik słownika (ZIP, XML albo CSV) w kilobajtach. */
    public const int IMPORT_MAX_KB = 20480;

    public function __construct(
        private DictionaryScreen $screen,
    ) {}

    public function index(Request $request, IcdCodeList $codes, LatestDictionarySync $latest): View
    {
        $search = $request->string('q')->trim()->limit(100, '')->toString();
        $state = $request->string('state')->toString();
        $state = in_array($state, [IcdCodeList::ACTIVE, IcdCodeList::WITHDRAWN], true) ? $state : null;

        return $this->screen->show($request, DictionaryTab::Icd, [
            'search' => $search,
            'state' => $state,
            'codes' => $codes->page($search, $state, self::PER_PAGE),
            'activeCount' => $codes->activeCount(),
            'sync' => $latest->for(IcdUpdater::KEY),
        ]);
    }

    public function sync(DictionarySyncs $syncs, CurrentAccount $account, CurrentZone $zone): RedirectResponse
    {
        $back = $this->screen->back(DictionaryTab::Icd);

        try {
            $syncs->start(IcdUpdater::KEY, DictionarySyncTrigger::Admin, $zone->get()->name, AccountKey::of($account->require()));
        } catch (DictionarySyncBusy) {
            return $back->withErrors(['sync' => PackageText::get('dictionary_sync.busy')]);
        }

        return $back->with(StatusMessage::KEY, PackageText::get('dictionary_sync.started'));
    }

    public function checkConnection(IcdUpdater $updater): RedirectResponse
    {
        $back = $this->screen->back(DictionaryTab::Icd);

        if ($updater->probe()) {
            return $back->with(StatusMessage::KEY, PackageText::get('icd10.connection_ok'));
        }

        return $back->withErrors(['connection' => PackageText::get('icd10.connection_failed')]);
    }

    public function import(Request $request, IcdImporter $importer): RedirectResponse
    {
        $request->validate(['file' => ['required', 'file', 'mimes:zip,xml,csv,txt', 'max:' . self::IMPORT_MAX_KB]]);
        $back = $this->screen->back(DictionaryTab::Icd);
        $file = $request->file('file');
        $path = $file instanceof UploadedFile ? $file->getRealPath() : false;

        try {
            $result = $importer->import(is_string($path) ? $path : '');
        } catch (RuntimeException $exception) {
            return $back->withErrors(['file' => $exception->getMessage()]);
        }

        if ($file instanceof UploadedFile && is_string($path)) {
            $name = Carbon::now()->format('Y-m-d_His') . '-' . (string) preg_replace('/[^A-Za-z0-9._-]/', '_', basename($file->getClientOriginalName()));
            IcdArchive::store($path, $name);
        }

        return $back->with(StatusMessage::KEY, PackageText::get('icd10.imported', ['summary' => DictionarySyncSummary::of($result)]));
    }
}
