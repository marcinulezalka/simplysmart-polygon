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

namespace Simplysmart\Polygon\Tests\Integration\Articles;

use Illuminate\Contracts\View\Factory as ViewFactory;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Simplysmart\Polygon\Articles\ArticleRegistry;
use Simplysmart\Polygon\Http\Controllers\Articles\ListArticlesController;
use Simplysmart\Polygon\Http\Controllers\Articles\ShowArticleController;
use Simplysmart\Polygon\Tests\Fixtures\Articles\ExampleArticle;
use Simplysmart\Polygon\Support\PolygonConfig;
use Tests\TestCase;

/**
 * Publiczne artykuły (`/artykuly/<tytuł>`): artykuł zarejestrowany przez paczkę jest dostępny bez logowania
 * i ciasteczek, z podglądem linku, hashtagami i nawigacją (kategorie, archiwum); niezarejestrowany daje 404.
 * RefreshDatabase: organizacja hero niesie domyślny motyw instalacji (Theme\ThemeDefaults, View\ColorThemePreference).
 */
class ArticlePageTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config([PolygonConfig::PUBLIC_SITE => true]);
        $this->app->make(ViewFactory::class)->addNamespace(ExampleArticle::VIEWS, __DIR__ . '/../../Fixtures/Articles/views');
        $this->app->make(ArticleRegistry::class)->add(new ExampleArticle());
    }

    public function test_a_registered_article_is_public_and_sets_no_cookies(): void
    {
        $article = new ExampleArticle();
        $url = route(ShowArticleController::ROUTE, ['article' => $article->slug()]);
        $response = $this->get('/artykuly/' . $article->slug());

        $response->assertOk()->assertSee($article->title())->assertSee('Treść przykładowego artykułu.')
            ->assertSee('<link rel="canonical" href="' . $url . '">', false)
            ->assertSee('<meta property="og:image" content="' . asset($article->imagePath('og.jpg')) . '">', false);
        $response->assertSee('#Przyklad')
            ->assertSee('aria-label="Udostępnij artykuł"', false)
            ->assertSee('id="pg-article-share-url" type="url" value="' . $url . '"', false)
            ->assertSee('href="' . asset((string) $article->pdfPath()) . '" download', false)
            ->assertSee('data-pg-article-print="' . asset((string) $article->pdfPath()) . '"', false)
            ->assertSee(route(ListArticlesController::CATEGORY_ROUTE, ['category' => 'testy']), false)
            ->assertSee(route(ListArticlesController::ARCHIVE_ROUTE, ['year' => 2026, 'month' => '12']), false)
            ->assertSee('Grudzień')
            ->assertSee('<footer class="pg-site-footer">', false)
            ->assertSee('aria-label="Mapa strony"', false)
            ->assertSee(route('polygon.privacy'), false);
        $this->assertSame([], $response->headers->getCookies());
    }

    public function test_lists_show_registered_articles_by_category_and_period(): void
    {
        $article = new ExampleArticle();

        foreach (['/artykuly', '/artykuly/kategoria/testy', '/artykuly/archiwum/2026', '/artykuly/archiwum/2026/12'] as $url) {
            $response = $this->get($url);
            $response->assertOk()->assertSee($article->title());
            $this->assertSame([], $response->headers->getCookies());
        }

        $this->get('/artykuly/archiwum/2026/12')->assertSee('Grudzień 2026');
        $this->get('/artykuly/kategoria/nie-ma-takiej')->assertNotFound();
        $this->get('/artykuly/archiwum/2025')->assertNotFound();
    }

    public function test_an_unknown_article_is_not_found(): void
    {
        $this->get('/artykuly/nie-ma-takiego')->assertNotFound();
    }
}
