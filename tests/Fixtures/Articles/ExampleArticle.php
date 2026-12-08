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

namespace Simplysmart\Polygon\Tests\Fixtures\Articles;

use Simplysmart\Polygon\Contracts\PublicArticle;

/**
 * Artykuł testowy paczki `shop` (treść w `views/example.blade.php`, przestrzeń widoków VIEWS).
 */
final class ExampleArticle implements PublicArticle
{
    public const string VIEWS = 'shop-articles';

    public function slug(): string
    {
        return 'przykladowy-artykul';
    }

    public function title(): string
    {
        return 'Przykładowy artykuł';
    }

    public function topic(): string
    {
        return 'Testy';
    }

    public function lead(): string
    {
        return 'Wstęp przykładowego artykułu.';
    }

    public function description(): string
    {
        return 'Opis przykładowego artykułu.';
    }

    public function publishedAt(): string
    {
        return '2026-12-08';
    }

    public function readingMinutes(): int
    {
        return 1;
    }

    public function hashtags(): array
    {
        return ['Przyklad', 'Testy'];
    }

    public function coverAlt(): string
    {
        return 'Okładka przykładowego artykułu';
    }

    public function contentView(): string
    {
        return self::VIEWS . '::example';
    }

    public function imagePath(string $file): string
    {
        return 'vendor/shop/articles/' . $this->slug() . '/' . $file;
    }

    public function pdfPath(): ?string
    {
        return 'vendor/shop/articles/' . $this->slug() . '/przyklad.pdf';
    }
}
