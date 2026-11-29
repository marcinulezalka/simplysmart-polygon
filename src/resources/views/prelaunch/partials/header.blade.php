{{-- Nagłówek stron startowych Polygon (prelaunch/show, prelaunch/legal): znak z odnośnikiem do `polygon.home` ze znaczkiem
etapu obok (po lewej) i przełącznik trybu kolorów auto / jasny / ciemny / WCAG / WCAG duży kontrast (Enums\ColorTheme) — grupa radiowa
z przesuwanym wskaźnikiem (resources/js/theme-toggle.js, ciasteczko View\ColorThemePreference wspólne ze strefami; bez JS
ukryty, strona zostaje w trybie z ciasteczka albo systemu). Wymaga `$icon` i `$themePreference` z widoku. --}}
<header class="pg-prelaunch__header">
    <div class="pg-prelaunch__identity">
        <a href="{{ route('polygon.home') }}" class="pg-prelaunch__brand" aria-label="{{ text('prelaunch.footer.home_aria') }}"><x-polygon::brand-logo style="height:1.75rem;width:auto" /></a>
        <span class="pg-badge pg-prelaunch__live"><span class="pg-prelaunch__dot" aria-hidden="true"></span>{{ text('prelaunch.badge') }}</span>
    </div>
    <div class="pg-prelaunch__nav">
        @php
            $themeOptions = [
                \Simplysmart\Polygon\Enums\ColorTheme::Auto->value => 'sun-moon',
                \Simplysmart\Polygon\Enums\ColorTheme::Light->value => 'sun',
                \Simplysmart\Polygon\Enums\ColorTheme::Dark->value => 'moon',
                \Simplysmart\Polygon\Enums\ColorTheme::Wcag->value => 'accessibility',
                \Simplysmart\Polygon\Enums\ColorTheme::WcagContrast->value => 'contrast',
            ];
            $currentTheme = $themePreference->current();
        @endphp
        <fieldset class="pg-prelaunch__theme" data-pg-theme-switch data-pg-theme-cookie="{{ \Simplysmart\Polygon\View\ColorThemePreference::COOKIE }}" hidden>
            <legend class="pg-prelaunch__sr-only">{{ text('prelaunch.theme.legend') }}</legend>
            <span class="pg-prelaunch__theme-thumb" aria-hidden="true"></span>
            @foreach ($themeOptions as $themeValue => $themeIcon)
                @php($themeOption = \Simplysmart\Polygon\Enums\ColorTheme::from($themeValue))
                <label class="pg-prelaunch__theme-option" title="{{ $themeOption->label() }}">
                    <input type="radio" class="pg-prelaunch__app-input" name="pg-theme" value="{{ $themeValue }}" @checked($themeOption === $currentTheme)>
                    {!! $icon($themeIcon, 'pg-icon') !!}
                    <span class="pg-prelaunch__sr-only">{{ $themeOption->label() }}</span>
                </label>
            @endforeach
        </fieldset>
    </div>
</header>
