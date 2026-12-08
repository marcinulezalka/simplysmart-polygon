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
use Simplysmart\Polygon\Articles\ArticleRegistry;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * Publiczna strona artykułu (`polygon.articles.show`, routes/articles.php): dla każdego, bez logowania i sesji.
 * Artykuł spoza Articles\ArticleRegistry daje 404.
 */
final readonly class ShowArticleController
{
    public const string ROUTE = 'polygon.articles.show';

    public function __construct(
        private ViewFactory $views,
        private ArticleRegistry $articles,
    ) {}

    public function __invoke(string $article): View
    {
        return $this->views->make('polygon::articles.show', [
            'article' => $this->articles->find($article) ?? throw new NotFoundHttpException(),
        ]);
    }
}
