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

namespace Simplysmart\Polygon\Models;

use Illuminate\Support\Carbon;
use Simplysmart\Polygon\Database\ColumnNames;
use Simplysmart\Polygon\Enums\LegalDocumentType;

/**
 * Wersja dokumentu prawnego (`document`: Enums\LegalDocumentType): szkic (`version` i `published_at` null) albo
 * opublikowana wersja o kolejnym numerze w obrębie dokumentu. Tytuł i treść (Markdown) w każdym języku interfejsu
 * w `json_i18n` jako `{język: {title, body}}`, jak w polityce cookies; `name` to etykieta wersji.
 *
 * @property LegalDocumentType $document
 * @property int|null $version
 * @property Carbon|null $published_at
 */
final class LegalDocument extends DataModel
{
    public const string TABLE = 'legal_documents';

    /** Klucz `json_attributes` z imieniem i nazwiskiem konta, które opublikowało wersję (zapis z chwili publikacji). */
    public const string PUBLISHED_BY = 'published_by';

    protected $table = self::TABLE;

    /**
     * Imię i nazwisko konta, które opublikowało wersję; null — publikacja bez konta (np. seeder przy wdrożeniu).
     */
    public function publishedBy(): ?string
    {
        $name = $this->jsonAttribute(self::PUBLISHED_BY);

        return is_string($name) && trim($name) !== '' ? $name : null;
    }

    /**
     * Tytuł i treść w języku `$locale` (puste, gdy brak tłumaczenia).
     *
     * @return array{title: string, body: string}
     */
    public function content(string $locale): array
    {
        $i18n = $this->getAttribute(ColumnNames::JSON_I18N);
        $entry = is_array($i18n) && is_array($i18n[$locale] ?? null) ? $i18n[$locale] : [];

        return [
            'title' => is_string($entry['title'] ?? null) ? $entry['title'] : '',
            'body' => is_string($entry['body'] ?? null) ? $entry['body'] : '',
        ];
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['document' => LegalDocumentType::class, 'version' => 'integer', 'published_at' => 'datetime', ColumnNames::JSON_I18N => 'array'];
    }
}
