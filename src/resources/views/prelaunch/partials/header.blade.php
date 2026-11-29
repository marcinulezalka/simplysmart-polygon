{{-- Nagłówek stron startowych Polygon (prelaunch/show, prelaunch/legal): znak z odnośnikiem do `polygon.home` i znaczek
etapu. --}}
<header class="pg-prelaunch__header">
    <a href="{{ route('polygon.home') }}" class="pg-prelaunch__brand" aria-label="{{ text('prelaunch.footer.home_aria') }}"><x-polygon::brand-logo style="height:1.75rem;width:auto" /></a>
    <nav class="pg-prelaunch__nav" aria-label="Główna">
        <span class="pg-badge pg-prelaunch__live"><span class="pg-prelaunch__dot" aria-hidden="true"></span>{{ text('prelaunch.badge') }}</span>
    </nav>
</header>
