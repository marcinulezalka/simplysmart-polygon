{{-- Układ publicznych stron artykułów (docs/artykuly.md): znak Polygon, nawigacja z lewej (kategorie i archiwum,
articles/nav.blade.php) i treść w `.pg-site-sheet`, pod nią wspólna stopka odsłaniana przy przewijaniu
(components/site-footer). Bez sesji i ciasteczek, więc bez formularzy i paska zgody. Sekcje: `title`,
`head` (meta strony), `content`. --}}
@inject('themePreference', \Simplysmart\Polygon\View\ColorThemePreference::class)
@inject('fontSizePreference', \Simplysmart\Polygon\View\FontSizePreference::class)
<!DOCTYPE html>
<html lang="pl" data-theme="{{ $themePreference->current()->value }}" data-font-size="{{ $fontSizePreference->current()->value }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title') — Polygon</title>
    @yield('head')
    @packageAssets('polygon', \Simplysmart\Polygon\Theme\ThemeAssets::ARTICLE)
</head>
<body class="pg-body pg-site-page">
    <div class="pg-site-sheet">
    <div class="pg-article">
        <header class="pg-article__bar">
            <a href="{{ route('polygon.home') }}" aria-label="Polygon, strona główna"><x-polygon::brand-logo style="height:1.75rem;width:auto" /></a>
        </header>
        <div class="pg-article__layout">
            @include('polygon::articles.nav')
            <main class="pg-article__main">
                @yield('content')
            </main>
        </div>
    </div>
    </div>
    <x-polygon::site-footer />
    @stack('scripts')
</body>
</html>
