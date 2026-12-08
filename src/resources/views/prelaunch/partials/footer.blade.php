{{-- Stopka stron startowych Polygon (prelaunch/show, prelaunch/legal): wspólna stopka publicznych stron
(components/site-footer — mapa strony, prawa autorskie, znak simplysmart, odsłaniana spod `.pg-site-sheet`) z przyciskiem
„Ustawienia cookies” w kolumnie dokumentów (otwiera okno zgód, resources/js/cookie-consent.js — bez JS ukryty, bo bez
skryptu nie działa). --}}
<x-polygon::site-footer>
    <x-slot:legal><button type="button" data-pg-consent-open hidden>{{ text('prelaunch.consent.open_settings') }}</button></x-slot:legal>
</x-polygon::site-footer>
