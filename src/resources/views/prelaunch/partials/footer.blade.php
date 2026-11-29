{{-- Stopka stron startowych Polygon (prelaunch/show, prelaunch/legal): prawa autorskie, dokumenty prawne
(Prelaunch\LegalDocument) z przyciskiem „Ustawienia cookies” (otwiera okno zgód, resources/js/cookie-consent.js —
bez JS ukryty, bo bez skryptu nie działa) i autor realizacji. --}}
<footer class="pg-prelaunch__footer">
    <span>{{ text('prelaunch.footer.copyright') }}</span>
    <nav class="pg-prelaunch__legal-nav" aria-label="{{ text('prelaunch.legal.footer_aria') }}">
        @foreach (\Simplysmart\Polygon\Prelaunch\LegalDocument::cases() as $legalDocument)
            <a href="{{ route($legalDocument->routeName()) }}" @if (request()->routeIs($legalDocument->routeName())) aria-current="page" @endif>{{ $legalDocument->title() }}</a>
        @endforeach
        <button type="button" class="pg-prelaunch__legal-button" data-pg-consent-open hidden>{{ text('prelaunch.consent.open_settings') }}</button>
    </nav>
    <span class="pg-prelaunch__credit">
        {{ text('prelaunch.footer.built_by') }}
        <a href="{{ url('/') }}" aria-label="{{ text('prelaunch.footer.simplysmart_aria') }}"><x-polygon::simplysmart-logo /></a>
    </span>
</footer>
