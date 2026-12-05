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
use Simplysmart\Polygon\Http\FileResponse;
use Simplysmart\Polygon\Http\StatusMessage;
use Simplysmart\Polygon\Localization\PackageText;
use Simplysmart\Polygon\Panel\DictionaryTab;
use Simplysmart\Polygon\Translation\TranslationDocuments;
use Simplysmart\Polygon\Translation\TranslationFileRejected;
use Simplysmart\Polygon\Translation\TranslationImport;
use Simplysmart\Polygon\Translation\TranslationLanguages;
use Simplysmart\Polygon\Models\Dictionaries\Language;
use Simplysmart\Polygon\Translation\TranslationTemplate;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * Zakładka „Tłumaczenia” słowników panelu: włączone języki z liczbą tłumaczeń względem języka źródłowego. Pobrania (`dictionaries.view`, pliki JSON): szablon włączonego
 * języka z istniejącymi tłumaczeniami, pusty szablon nowego języka i eksport wszystkich włączonych języków w jednym pliku
 * (Translation\TranslationTemplate). Przesłanie (`dictionaries.manage`): do TranslationImport::MAX_FILES plików
 * w formacie szablonu albo eksportu (Translation\TranslationDocuments); każdy dokument musi wskazywać włączony język
 * inny niż źródłowy, inaczej nic nie jest zapisywane. Języki — Translation\TranslationLanguages.
 */
final readonly class TranslationController
{
    public const string FIELD = 'files';

    public function __construct(
        private DictionaryScreen $screen,
        private TranslationTemplate $template,
        private TranslationLanguages $languages,
    ) {}

    public function index(Request $request): View
    {
        $source = $this->languages->source();
        $targets = array_map(fn(Language $language): array => ['language' => $language, 'counts' => $this->template->counts($language->code, $source)], $this->languages->targets());

        return $this->screen->show($request, DictionaryTab::Translations, ['translationLanguages' => $targets, 'source' => $source]);
    }

    public function download(string $language): Response
    {
        $code = in_array($language, $this->languages->codes(), true) ? $language : throw new NotFoundHttpException();

        return $this->json($this->template->for($code, $this->languages->source()), 'translations-' . $code . '.json');
    }

    public function template(): Response
    {
        return $this->json($this->template->blank($this->languages->source()), 'translations-template.json');
    }

    public function export(): Response
    {
        return $this->json($this->template->all($this->languages->codes(), $this->languages->source()), 'translations.json');
    }

    public function import(Request $request, TranslationDocuments $documents, TranslationImport $import): RedirectResponse
    {
        $request->validate([
            self::FIELD => ['required', 'array', 'max:' . TranslationImport::MAX_FILES],
            self::FIELD . '.*' => ['required', 'file', 'extensions:json', 'max:' . TranslationImport::MAX_KILOBYTES],
        ], [], [self::FIELD => PackageText::get('panel.dictionaries.translations.files'), self::FIELD . '.*' => PackageText::get('panel.dictionaries.translations.files')]);
        $back = $this->screen->back(DictionaryTab::Translations);
        $languages = $this->languages->codes();
        $parsed = [];
        $files = $request->file(self::FIELD);

        foreach (is_array($files) ? $files : [] as $file) {
            $name = $file->getClientOriginalName();

            try {
                $found = $documents->parse($file->getContent());
            } catch (TranslationFileRejected) {
                return $back->withErrors([self::FIELD => PackageText::get('panel.dictionaries.translations.invalid', ['file' => $name])]);
            }

            foreach ($found as $document) {
                if (! in_array($document['language'], $languages, true)) {
                    return $back->withErrors([self::FIELD => PackageText::get('panel.dictionaries.translations.unknown', ['file' => $name, 'language' => $document['language']])]);
                }

                $parsed[] = $document;
            }
        }

        $count = 0;
        $source = $this->languages->source();

        foreach ($parsed as $document) {
            $count += $import->import($document['language'], $source, $document['texts']);
        }

        return $back->with(StatusMessage::KEY, PackageText::get('panel.dictionaries.translations.imported', ['count' => local_number($count)]));
    }

    /**
     * @param array<string, mixed> $data
     */
    private function json(array $data, string $filename): Response
    {
        return FileResponse::attachment(json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR), 'application/json', $filename);
    }
}
