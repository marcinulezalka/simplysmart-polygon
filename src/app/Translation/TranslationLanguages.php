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

namespace Simplysmart\Polygon\Translation;

use Illuminate\Config\Repository;
use Simplysmart\Polygon\Database\ColumnNames;
use Simplysmart\Polygon\Models\Dictionaries\Language;
use Simplysmart\Polygon\Queries\Dictionaries\DefaultEntries;

/**
 * Języki tłumaczeń w panelu: źródłowy — domyślny język aplikacji (słownik, bez wpisu `app.locale`) — i docelowe:
 * włączone języki słownika poza źródłowym, z kodem pasującym do TranslationDocuments::LOCALE_PATTERN.
 */
final readonly class TranslationLanguages
{
    public function __construct(
        private DefaultEntries $defaults,
        private Repository $config,
    ) {}

    public function source(): string
    {
        return $this->defaults->language()->code ?? $this->config->string('app.locale');
    }

    /**
     * Włączone języki docelowe po nazwie.
     *
     * @return list<Language>
     */
    public function targets(): array
    {
        $query = Language::query();
        $query->where(ColumnNames::IS_ACTIVE, true);
        $query->where(Language::CODE, '!=', $this->source());
        $query->orderBy(ColumnNames::NAME);

        return array_values($query->get()->filter(static fn(Language $language): bool => preg_match(TranslationDocuments::LOCALE_PATTERN, $language->code) === 1)->all());
    }

    /**
     * @return list<string>
     */
    public function codes(): array
    {
        return array_map(static fn(Language $language): string => $language->code, $this->targets());
    }
}
