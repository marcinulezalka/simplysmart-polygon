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

namespace Simplysmart\Polygon\Http\Controllers\Articles;

use Illuminate\Contracts\View\Factory as ViewFactory;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Carbon;
use Simplysmart\Polygon\Articles\ArticleRegistry;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * Publiczne listy artykułów (routes/articles.php): wszystkie, kategoria i archiwum roku albo miesiąca. Pusta
 * kategoria albo okres daje 404.
 */
final readonly class ListArticlesController
{
    public const string INDEX_ROUTE = 'polygon.articles.index';

    public const string CATEGORY_ROUTE = 'polygon.articles.category';

    public const string ARCHIVE_ROUTE = 'polygon.articles.archive';

    public function __construct(
        private ViewFactory $views,
        private ArticleRegistry $articles,
    ) {}

    public function index(): View
    {
        return $this->list('Artykuły', $this->articles->all());
    }

    public function category(string $category): View
    {
        $name = $this->articles->categories()[$category]['name'] ?? throw new NotFoundHttpException();

        return $this->list($name, $this->articles->inCategory($category), category: $category);
    }

    public function archive(string $year, ?string $month = null): View
    {
        $heading = $month === null ? $year : Carbon::createMidnightDate((int) $year, (int) $month, 1)->settings(['locale' => 'pl'])->isoFormat('MMMM YYYY');

        return $this->list(mb_convert_case($heading, MB_CASE_TITLE), $this->articles->publishedIn((int) $year, $month === null ? null : (int) $month), period: [(int) $year, $month === null ? null : (int) $month]);
    }

    /**
     * @param list<\Simplysmart\Polygon\Contracts\PublicArticle> $articles
     * @param array{int, ?int}|null $period
     */
    private function list(string $heading, array $articles, ?string $category = null, ?array $period = null): View
    {
        if ($articles === []) {
            throw new NotFoundHttpException();
        }

        return $this->views->make('polygon::articles.index', [
            'heading' => $heading,
            'articles' => $articles,
            'currentCategory' => $category,
            'currentPeriod' => $period,
        ]);
    }
}
