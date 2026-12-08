{{-- Nawigacja artykułów (articles/layout.blade.php): kategorie z liczbą artykułów, pod nimi archiwum lat i miesięcy.
Bieżąca pozycja z $currentCategory (slug) albo $currentPeriod ([rok, miesiąc|null]); na stronie artykułu jego kategoria. --}}
@inject('articleRegistry', \Simplysmart\Polygon\Articles\ArticleRegistry::class)
@php
    use Simplysmart\Polygon\Http\Controllers\Articles\ListArticlesController;

    $activeCategory = $currentCategory ?? (isset($article) ? \Simplysmart\Polygon\Articles\ArticleRegistry::categorySlug($article) : null);
    $activePeriod = $currentPeriod ?? null;
    $monthName = static fn (int $year, int $month): string => mb_convert_case(\Illuminate\Support\Carbon::createMidnightDate($year, $month, 1)->locale('pl')->isoFormat('MMMM'), MB_CASE_TITLE);
@endphp
<nav class="pg-article__nav" aria-label="Artykuły">
    <h2>Kategorie</h2>
    <ul>
        <li><a href="{{ route(ListArticlesController::INDEX_ROUTE) }}" @if (request()->routeIs(ListArticlesController::INDEX_ROUTE)) aria-current="page" @endif>Wszystkie</a></li>
        @foreach ($articleRegistry->categories() as $slug => $category)
            <li><a href="{{ route(ListArticlesController::CATEGORY_ROUTE, ['category' => $slug]) }}" @if ($activeCategory === $slug) aria-current="page" @endif>{{ $category['name'] }} <span>{{ $category['count'] }}</span></a></li>
        @endforeach
    </ul>
    <h2>Archiwum</h2>
    <ul>
        @foreach ($articleRegistry->archive() as $year => $months)
            <li>
                <a href="{{ route(ListArticlesController::ARCHIVE_ROUTE, ['year' => $year]) }}" @if ($activePeriod === [$year, null]) aria-current="page" @endif>{{ $year }} <span>{{ array_sum($months) }}</span></a>
                <ul>
                    @foreach ($months as $month => $count)
                        <li><a href="{{ route(ListArticlesController::ARCHIVE_ROUTE, ['year' => $year, 'month' => sprintf('%02d', $month)]) }}" @if ($activePeriod === [$year, $month]) aria-current="page" @endif>{{ $monthName($year, $month) }} <span>{{ $count }}</span></a></li>
                    @endforeach
                </ul>
            </li>
        @endforeach
    </ul>
</nav>
