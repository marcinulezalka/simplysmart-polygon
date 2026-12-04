{{-- Kolumna 1: spis bazowy systemu ($groups) jako szuflada nawigacji M3 (`.pg-nav-drawer`). --}}
<nav class="pg-nav-drawer" aria-label="{{ text('polygon::documentation.index') }}">
    @foreach ($groups as $group)
        <h2 class="pg-doc__group pg-nav-drawer__headline">{{ $group['title'] }}</h2>
        <ul class="pg-doc__list pg-nav-drawer__list">
            @foreach ($group['items'] as $item)
                <li><a class="pg-nav-drawer__item" href="{{ $item['url'] }}" @if ($item['current']) aria-current="page" @endif>{{ $item['title'] }}</a></li>
            @endforeach
        </ul>
    @endforeach
</nav>
