{{-- Stronicowanie listy panelu (poprzednia, numer strony, następna); bez drugiej strony nic. $paginator: LengthAwarePaginator. --}}
@if ($paginator->hasPages())
    <nav class="pg-panel__pager" aria-label="{{ text('polygon::panel.pager.label') }}">
        @if ($paginator->previousPageUrl())<a class="pg-button pg-button--outlined" href="{{ $paginator->previousPageUrl() }}" rel="prev">{{ text('polygon::panel.pager.previous') }}</a>@endif
        <span class="pg-body-medium">{{ text('polygon::panel.pager.page', ['page' => $paginator->currentPage(), 'pages' => $paginator->lastPage()]) }}</span>
        @if ($paginator->nextPageUrl())<a class="pg-button pg-button--outlined" href="{{ $paginator->nextPageUrl() }}" rel="next">{{ text('polygon::panel.pager.next') }}</a>@endif
    </nav>
@endif
