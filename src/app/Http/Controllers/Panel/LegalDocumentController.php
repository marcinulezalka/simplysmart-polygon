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
use Simplysmart\Polygon\Contracts\InterfaceLocales;
use Simplysmart\Polygon\Contracts\CurrentAccount;
use Simplysmart\Polygon\Enums\LegalDocumentType;
use Simplysmart\Polygon\Http\StatusMessage;
use Simplysmart\Polygon\Legal\LegalDocumentRejected;
use Simplysmart\Polygon\Legal\LegalDocuments;
use Simplysmart\Polygon\Localization\PackageText;
use Simplysmart\Polygon\Panel\PanelScreen;
use Simplysmart\Polygon\Queries\Legal\LegalDocumentVersions;
use Simplysmart\Polygon\Zones\PolygonPermission;

/**
 * Sekcja „Dokumenty prawne” panelu (`settings.view`): zakładki dokumentów (Enums\LegalDocumentType z adresu, nieznany —
 * 404), szkic albo bieżąca wersja z tytułem i treścią Markdown w każdym języku interfejsu i opublikowane wersje; zapis
 * szkicu i publikacja kolejnej wersji (`settings.manage`). Zmiany zapisuje historia tabeli `legal_documents` z aktorem.
 */
final readonly class LegalDocumentController
{
    public const string INDEX = 'legal-documents.index';

    private const int BODY_MAX_LENGTH = 100000;

    public function __construct(
        private PanelScreen $screen,
        private LegalDocumentVersions $versions,
        private InterfaceLocales $locales,
        private ViewFactory $views,
        private Redirector $redirect,
    ) {}

    public function index(Request $request, ?LegalDocumentType $document = null): View
    {
        $document ??= LegalDocumentType::Privacy;
        $draft = $this->versions->draft($document);

        return $this->views->make('polygon::panel.legal-documents', [
            ...$this->screen->data($request),
            'document' => $document,
            'content' => $draft ?? $this->versions->current($document),
            'isDraft' => $draft !== null,
            'versions' => $this->versions->published($document),
            'locales' => $this->locales->enabled(),
            'defaultLocale' => $this->locales->default(),
            'canManage' => $this->screen->can(PolygonPermission::SettingsManage),
        ]);
    }

    public function update(Request $request, LegalDocumentType $document, LegalDocuments $documents): RedirectResponse
    {
        $locales = $this->locales->enabled();
        $rules = [];

        foreach ($locales as $locale) {
            $rules["title.{$locale}"] = ['nullable', 'string', 'max:255'];
            $rules["body.{$locale}"] = ['nullable', 'string', 'max:' . self::BODY_MAX_LENGTH];
        }

        $validated = $request->validate($rules);
        $titles = is_array($validated['title'] ?? null) ? $validated['title'] : [];
        $bodies = is_array($validated['body'] ?? null) ? $validated['body'] : [];
        $content = [];

        foreach ($locales as $locale) {
            $content[$locale] = [
                'title' => is_string($titles[$locale] ?? null) ? trim($titles[$locale]) : '',
                'body' => is_string($bodies[$locale] ?? null) ? $bodies[$locale] : '',
            ];
        }

        $documents->saveDraft($document, $content);

        return $this->back($document)->with(StatusMessage::KEY, PackageText::get('panel.legal.saved', ['document' => $document->label()]));
    }

    public function publish(LegalDocumentType $document, LegalDocuments $documents, CurrentAccount $account): RedirectResponse
    {
        try {
            $published = $documents->publish($document, $this->locales->default(), $account->require()->name);
        } catch (LegalDocumentRejected) {
            return $this->back($document)->withErrors(['document' => PackageText::get('panel.legal.rejected', ['locale' => strtoupper($this->locales->default())])]);
        }

        return $this->back($document)->with(StatusMessage::KEY, PackageText::get('panel.legal.published', ['document' => $document->label(), 'version' => (string) $published->version]));
    }

    private function back(LegalDocumentType $document): RedirectResponse
    {
        return $this->redirect->route($this->screen->route(self::INDEX), ['document' => $document->value]);
    }
}
