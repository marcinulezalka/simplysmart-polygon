{{-- Lista artykułów (Http\Controllers\Articles\ListArticlesController): wszystkie, kategoria albo archiwum.
$heading, $articles: list<Contracts\PublicArticle>. --}}
@extends('polygon::articles.layout')

@section('title', $heading)

@section('head')
    <meta name="description" content="Artykuły Polygon: {{ $heading }}">
    <link rel="canonical" href="{{ url()->current() }}">
@endsection

@section('content')
    <h1 class="pg-article__heading">{{ $heading }}</h1>
    <div class="pg-article__list">
        @foreach ($articles as $item)
            @php($itemUrl = route(\Simplysmart\Polygon\Http\Controllers\Articles\ShowArticleController::ROUTE, ['article' => $item->slug()]))
            <article class="pg-article__card">
                <a href="{{ $itemUrl }}" tabindex="-1" aria-hidden="true"><img src="{{ asset($item->imagePath('cover.jpg')) }}" width="864" height="1152" alt="" loading="lazy"></a>
                <div>
                    <span class="pg-badge">{{ $item->topic() }}</span>
                    <h2><a href="{{ $itemUrl }}">{{ $item->title() }}</a></h2>
                    <p>{{ $item->lead() }}</p>
                    <p class="pg-article__meta"><time datetime="{{ $item->publishedAt() }}">{{ \Illuminate\Support\Carbon::parse($item->publishedAt())->locale('pl')->translatedFormat('j F Y') }}</time> · {{ $item->readingMinutes() }} min czytania</p>
                </div>
            </article>
        @endforeach
    </div>
@endsection
