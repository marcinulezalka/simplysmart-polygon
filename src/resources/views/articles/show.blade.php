{{-- Publiczna strona artykułu (Http\Controllers\Articles\ShowArticleController, docs/artykuly.md) w articles/layout: nagłówek
z okładką, treść z widoku paczki (contentView()), hashtagi, zachęta do zapisu oraz ikony udostępniania, PDF i druku (articles/share.blade.php) nad treścią
i na jej końcu, z oknem adresu do skopiowania.
$article: Contracts\PublicArticle. --}}
@extends('polygon::articles.layout')
@php
    /** @var \Simplysmart\Polygon\Contracts\PublicArticle $article */
    $url = route(\Simplysmart\Polygon\Http\Controllers\Articles\ShowArticleController::ROUTE, ['article' => $article->slug()]);
    $shareImage = asset($article->imagePath('og.jpg'));
    $icons = \Simplysmart\Polygon\Icons\IconifyCollection::load(\Simplysmart\Polygon\Providers\PolygonServiceProvider::ROOT . '/resources/icons/lucide.json');
    $icon = static fn (string $name): string => $icons->svg($name, ['class' => 'pg-icon', 'aria-hidden' => 'true', 'focusable' => 'false']);
    $schema = [
        '@context' => 'https://schema.org',
        '@type' => 'Article',
        'headline' => $article->title(),
        'description' => $article->description(),
        'datePublished' => $article->publishedAt(),
        'image' => $shareImage,
        'inLanguage' => 'pl',
        'mainEntityOfPage' => $url,
        'publisher' => ['@type' => 'Organization', 'name' => 'simplysmart'],
    ];
@endphp

@section('title', $article->title())

@section('head')
    <meta name="description" content="{{ $article->description() }}">
    <link rel="canonical" href="{{ $url }}">
    <meta property="og:type" content="article">
    <meta property="og:site_name" content="Polygon">
    <meta property="og:locale" content="pl_PL">
    <meta property="og:title" content="{{ $article->title() }}">
    <meta property="og:description" content="{{ $article->description() }}">
    <meta property="og:url" content="{{ $url }}">
    <meta property="og:image" content="{{ $shareImage }}">
    <meta property="og:image:width" content="1200">
    <meta property="og:image:height" content="630">
    <meta property="article:published_time" content="{{ $article->publishedAt() }}">
    <script type="application/ld+json">{!! json_encode($schema, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_THROW_ON_ERROR) !!}</script>
@endsection

@section('content')
    <article>
        <header class="pg-article__hero">
            <div class="pg-article__intro">
                <span class="pg-badge">{{ $article->topic() }}</span>
                <h1>{{ $article->title() }}</h1>
                <p class="pg-article__lead">{{ $article->lead() }}</p>
                <p class="pg-article__meta"><time datetime="{{ $article->publishedAt() }}">{{ \Illuminate\Support\Carbon::parse($article->publishedAt())->locale('pl')->translatedFormat('j F Y') }}</time> · {{ $article->readingMinutes() }} min czytania</p>
                @include('polygon::articles.share')
            </div>
            <img src="{{ asset($article->imagePath('cover.jpg')) }}" width="864" height="1152" alt="{{ $article->coverAlt() }}">
        </header>
        <div class="pg-article__text">
            @include($article->contentView())
            @if ($article->hashtags() !== [])
                <p class="pg-article__tags" aria-label="Hashtagi">
                    @foreach ($article->hashtags() as $hashtag)
                        <span>#{{ $hashtag }}</span>
                    @endforeach
                </p>
            @endif
            <aside class="pg-article__cta">
                <h2>Polygon wystartował</h2>
                <p>Jeden core, wiele możliwości. Zapisz się na wdrożenie w swojej firmie.</p>
                <a class="pg-button" href="{{ route('polygon.home') }}">Zapisz się na wdrożenie</a>
            </aside>
            <div class="pg-article__share">
                <strong>Udostępnij artykuł</strong>
                @include('polygon::articles.share')
            </div>
        </div>
    </article>
    <dialog class="pg-dialog pg-article__dialog" id="pg-article-share" aria-labelledby="pg-article-share-title" aria-describedby="pg-article-share-hint">
        <h2 class="pg-dialog__headline" id="pg-article-share-title">Udostępnij artykuł</h2>
        <p id="pg-article-share-hint">Skopiuj adres i wklej go w wiadomości, poście albo e-mailu. Możesz też zaznaczyć adres i skopiować go skrótem Ctrl+C (na Macu Cmd+C).</p>
        <div class="pg-text-field pg-text-field--trailing">
            <input class="pg-text-field__input" id="pg-article-share-url" type="url" value="{{ $url }}" readonly placeholder=" ">
            <label class="pg-text-field__label" for="pg-article-share-url">Adres artykułu</label>
            <span class="pg-text-field__trailing"><button type="button" data-pg-article-copy aria-label="Kopiuj adres" title="Kopiuj adres">{!! $icon('copy') !!}</button></span>
        </div>
        <p class="pg-article__copied" role="status" data-pg-article-copied></p>
        <div class="pg-dialog__actions">
            <button type="button" class="pg-button pg-button--text" data-pg-article-close>Zamknij</button>
        </div>
    </dialog>
@endsection

@push('scripts')
    <script>
        (() => {
            const dialog = document.getElementById('pg-article-share');
            const field = document.getElementById('pg-article-share-url');
            const status = dialog.querySelector('[data-pg-article-copied]');

            let opener = null;

            document.querySelectorAll('[data-pg-article-share]').forEach((button) => button.addEventListener('click', () => {
                opener = button;
                status.textContent = '';
                dialog.showModal();
                field.select();
            }));
            dialog.querySelector('[data-pg-article-close]').addEventListener('click', () => dialog.close());
            dialog.addEventListener('close', () => opener?.focus());
            dialog.addEventListener('click', (event) => event.target === dialog && dialog.close());
            dialog.querySelector('[data-pg-article-copy]').addEventListener('click', async () => {
                field.select();
                try {
                    await navigator.clipboard.writeText(field.value);
                    status.textContent = 'Skopiowano adres do schowka.';
                } catch {
                    status.textContent = document.execCommand('copy')
                        ? 'Skopiowano adres do schowka.'
                        : 'Nie udało się skopiować. Adres jest zaznaczony: użyj Ctrl+C (na Macu Cmd+C).';
                }
            });

            // Druk PDF: plik w ukrytej ramce i jej okno drukowania; gdy przeglądarka nie pozwala, PDF w nowej karcie.
            document.querySelectorAll('[data-pg-article-print]').forEach((button) => button.addEventListener('click', () => {
                const frame = document.createElement('iframe');
                frame.hidden = true;
                frame.title = 'PDF do druku';
                frame.src = button.dataset.pgArticlePrint;
                frame.addEventListener('load', () => {
                    try {
                        frame.contentWindow.focus();
                        frame.contentWindow.print();
                    } catch {
                        window.open(button.dataset.pgArticlePrint, '_blank', 'noopener');
                    }
                    setTimeout(() => frame.remove(), 60000);
                });
                document.body.append(frame);
            }));
        })();
    </script>
@endpush
