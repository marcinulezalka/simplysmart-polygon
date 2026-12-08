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

namespace Simplysmart\Polygon\Articles;

use Illuminate\Support\Str;
use Simplysmart\Polygon\Contracts\PublicArticle;

/**
 * Artykuły publiczne zarejestrowane przez paczki (docs/artykuly.md): provider paczki dodaje je przez
 * `callAfterResolving(ArticleRegistry::class, …)`. Listy są od najnowszego; kategoria to `topic()`, a jej adres
 * to `Str::slug(topic())`.
 */
final class ArticleRegistry
{
    /** @var array<string, PublicArticle> Slug => artykuł. */
    private array $articles = [];

    public function add(PublicArticle ...$articles): void
    {
        foreach ($articles as $article) {
            $this->articles[$article->slug()] = $article;
        }
    }

    public function find(string $slug): ?PublicArticle
    {
        return $this->articles[$slug] ?? null;
    }

    /** @return list<PublicArticle> Od najnowszego. */
    public function all(): array
    {
        $articles = array_values($this->articles);
        usort($articles, static fn(PublicArticle $a, PublicArticle $b): int => [$b->publishedAt(), $a->title()] <=> [$a->publishedAt(), $b->title()]);

        return $articles;
    }

    public static function categorySlug(PublicArticle $article): string
    {
        return Str::slug($article->topic());
    }

    /** @return array<string, array{name: string, count: int}> Slug kategorii => nazwa i liczba artykułów, alfabetycznie. */
    public function categories(): array
    {
        $categories = [];

        foreach ($this->all() as $article) {
            $slug = self::categorySlug($article);
            $categories[$slug] = ['name' => $article->topic(), 'count' => ($categories[$slug]['count'] ?? 0) + 1];
        }

        uasort($categories, static fn(array $a, array $b): int => strcoll($a['name'], $b['name']));

        return $categories;
    }

    /** @return list<PublicArticle> */
    public function inCategory(string $slug): array
    {
        return array_values(array_filter($this->all(), static fn(PublicArticle $article): bool => self::categorySlug($article) === $slug));
    }

    /** @return array<int, array<int, int>> Rok => miesiąc => liczba artykułów, od najnowszego. */
    public function archive(): array
    {
        $archive = [];

        foreach ($this->all() as $article) {
            [$year, $month] = self::yearAndMonth($article);
            $archive[$year][$month] = ($archive[$year][$month] ?? 0) + 1;
        }

        return $archive;
    }

    /** @return list<PublicArticle> Artykuły z roku albo z miesiąca roku. */
    public function publishedIn(int $year, ?int $month = null): array
    {
        return array_values(array_filter($this->all(), static function (PublicArticle $article) use ($year, $month): bool {
            [$articleYear, $articleMonth] = self::yearAndMonth($article);

            return $articleYear === $year && ($month === null || $articleMonth === $month);
        }));
    }

    /** @return array{int, int} */
    private static function yearAndMonth(PublicArticle $article): array
    {
        return [(int) substr($article->publishedAt(), 0, 4), (int) substr($article->publishedAt(), 5, 2)];
    }
}
