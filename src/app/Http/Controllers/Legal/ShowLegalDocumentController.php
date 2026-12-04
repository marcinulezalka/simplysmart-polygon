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

namespace Simplysmart\Polygon\Http\Controllers\Legal;

use Illuminate\Contracts\View\Factory as ViewFactory;
use Illuminate\Contracts\View\View;
use Illuminate\Foundation\Application;
use Illuminate\Http\Request;
use Simplysmart\Polygon\Contracts\InterfaceLocales;
use Simplysmart\Polygon\Enums\LegalDocumentType;
use Simplysmart\Polygon\Legal\LegalDocumentHtml;
use Simplysmart\Polygon\Queries\Legal\LegalDocumentVersions;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * Publiczna strona dokumentu prawnego (`polygon.legal.show`, bez logowania): bieżąca albo wskazana opublikowana wersja
 * w języku żądania (bez treści w nim — w języku domyślnym), ze spisem treści z nagłówków sekcji, listą wcześniejszych
 * wersji i odnośnikami do pozostałych opublikowanych dokumentów. Szkic i dokument bez opublikowanej wersji dają 404.
 */
final readonly class ShowLegalDocumentController
{
    public const string ROUTE = 'legal.show';

    public function __construct(
        private LegalDocumentVersions $versions,
        private InterfaceLocales $locales,
        private Application $app,
        private ViewFactory $views,
    ) {}

    public function __invoke(Request $request, string $document, ?string $version = null): View
    {
        $type = LegalDocumentType::tryFrom($document) ?? throw new NotFoundHttpException();
        $published = $this->versions->published($type);
        $shown = $version === null ? $published->first() : $published->first(static fn($entry): bool => $entry->version === (int) $version);

        if ($shown === null) {
            throw new NotFoundHttpException();
        }

        $content = $shown->content($this->app->getLocale());

        if (trim($content['body']) === '') {
            $content = $shown->content($this->locales->default());
        }

        $body = LegalDocumentHtml::render($content['body']);

        return $this->views->make('polygon::legal.show', [
            'type' => $type,
            'document' => $shown,
            'isCurrent' => $shown->is($published->first()),
            'title' => $content['title'] !== '' ? $content['title'] : $type->label(),
            'html' => $body['html'],
            'toc' => $body['toc'],
            'versions' => $published->all(),
            'related' => array_values(array_filter($this->versions->publishedTypes(), static fn(LegalDocumentType $other): bool => $other !== $type)),
        ]);
    }
}
