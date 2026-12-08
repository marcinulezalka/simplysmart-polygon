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

namespace Simplysmart\Polygon\Contracts;

/**
 * Artykuł publiczny pod `/artykuly/<slug>` (`polygon.articles.show`, docs/artykuly.md). Dostarcza go paczka,
 * która rejestruje go w Articles\ArticleRegistry; polygon ma tylko stronę, trasę i style.
 */
interface PublicArticle
{
    /** Człon adresu: tytuł jako slug (`Str::slug()`). */
    public function slug(): string;

    public function title(): string;

    /** Kategoria: plakietka nad tytułem i pozycja nawigacji (`/artykuly/kategoria/<slug kategorii>`). */
    public function topic(): string;

    /** Wstęp pod tytułem. */
    public function lead(): string;

    /** Opis w wynikach wyszukiwania i podglądzie linku. */
    public function description(): string;

    /** Data publikacji (Y-m-d). */
    public function publishedAt(): string;

    public function readingMinutes(): int;

    /** @return list<string> Hashtagi na końcu artykułu, bez `#`, np. `Cyberbezpieczeństwo`. */
    public function hashtags(): array;

    /** Tekst alternatywny okładki (`cover.jpg`). */
    public function coverAlt(): string;

    /** Widok z treścią artykułu, np. `<paczka>::articles.content.<slug>`. */
    public function contentView(): string;

    /**
     * Ścieżka obrazu w `public/` projektu (Assets\PackageAssets), np. `vendor/<paczka>/articles/<slug>/og.jpg`:
     * `cover.jpg` (864 × 1152) albo `og.jpg` (1200 × 630, podgląd linku).
     */
    public function imagePath(string $file): string;

    /**
     * PDF artykułu do pobrania i druku (ikony nad i pod artykułem) jako ścieżka w `public/` projektu albo null, gdy go
     * nie ma.
     */
    public function pdfPath(): ?string;
}
