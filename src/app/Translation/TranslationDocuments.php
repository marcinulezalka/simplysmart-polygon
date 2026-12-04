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

use JsonException;

/**
 * Dokumenty z pliku tłumaczeń JSON: pojedynczy szablon (TranslationTemplate::for() — `language`, `source`, `texts`)
 * albo eksport wielu języków (TranslationTemplate::all() — `source` i lista `languages` takich szablonów). Kody języków
 * muszą pasować do LOCALE_PATTERN (trafiają do ścieżek plików), a `texts` musi być obiektem; inaczej
 * TranslationFileRejected.
 */
final readonly class TranslationDocuments
{
    /** Kod języka albo ustawień regionalnych, np. `pl`, `en_GB`, `pt-BR`. */
    public const string LOCALE_PATTERN = '/^[a-z]{2,3}(?:[_-][A-Za-z]{2,4})?$/';

    /**
     * @return list<array{language: string, source: string, texts: array<mixed>}>
     *
     * @throws TranslationFileRejected
     */
    public function parse(string $json): array
    {
        try {
            $data = json_decode($json, true, 16, JSON_THROW_ON_ERROR);
        } catch (JsonException $exception) {
            throw TranslationFileRejected::because('invalid JSON: ' . $exception->getMessage());
        }

        if (! is_array($data)) {
            throw TranslationFileRejected::because('not an object');
        }

        $source = $data['source'] ?? null;
        $parts = is_array($data['languages'] ?? null) ? $data['languages'] : [$data];
        $documents = [];

        foreach ($parts as $part) {
            $documents[] = $this->document($part, $source);
        }

        if ($documents === []) {
            throw TranslationFileRejected::because('no languages');
        }

        return $documents;
    }

    /**
     * @return array{language: string, source: string, texts: array<mixed>}
     */
    private function document(mixed $part, mixed $source): array
    {
        $language = is_array($part) ? ($part['language'] ?? null) : null;
        $source = is_array($part) && is_string($part['source'] ?? null) ? $part['source'] : $source;
        $texts = is_array($part) ? ($part['texts'] ?? null) : null;

        if (! is_string($language) || preg_match(self::LOCALE_PATTERN, $language) !== 1
            || ! is_string($source) || preg_match(self::LOCALE_PATTERN, $source) !== 1 || ! is_array($texts)) {
            throw TranslationFileRejected::because('the file needs "language", "source" and "texts"');
        }

        return ['language' => $language, 'source' => $source, 'texts' => $texts];
    }
}
