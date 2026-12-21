{{-- Nagłówek stron startowych Polygon (prelaunch/show, prelaunch/legal): znak z odnośnikiem do `polygon.home` ze znaczkiem
etapu obok (po lewej), przełącznik trybu kolorów auto / jasny / ciemny — grupa radiowa z przesuwanym wskaźnikiem
(resources/js/theme-toggle.js) — i rozwijane okno „Dostępność” w wyglądzie karty formularza zapisu (szary nagłówek,
jasna treść, szara stopka „Przywróć domyślne” / „Gotowe”): rozmiar tekstu A / AA / AAA (Enums\FontSize), kontrast
standardowy / WCAG / WCAG duży kontrast i paleta motywu (Enums\ColorTheme::isPalette(); resources/js/accessibility-menu.js) —
wybór palety zastępuje tryb jasny/ciemny i kontrast powyżej, dopóki nie wybierze się innego trybu. Wybory trafiają do
ciasteczek View\ColorThemePreference i View\FontSizePreference wspólnych ze strefami; bez JS wszystkie trzy grupy są
ukryte, a strona zostaje w trybie z ciasteczek albo systemu.
Ikona okna „Dostępność” to `famicons:accessibility` z lokalnego zestawu resources/icons/famicons.json. Grupa `pg-palette`
znika, gdy instalacja ma `show_switcher: false` (sekcja `theme` pliku instalacji, Theme\ThemeDefaults) — reszta okna
(rozmiar tekstu, kontrast) zostaje.
Wymaga `$icon`, `$themePreference` i `$fontSizePreference` z widoku. --}}
@inject('themeDefaults', \Simplysmart\Polygon\Theme\ThemeDefaults::class)
@php
    $accessibilityIcons = \Simplysmart\Polygon\Icons\IconifyCollection::load(\Simplysmart\Polygon\Providers\PolygonServiceProvider::ROOT . '/resources/icons/famicons.json');
    $accessibilityIcon = static fn (string $class) => $accessibilityIcons->svg('accessibility', ['class' => $class, 'aria-hidden' => 'true', 'focusable' => 'false']);
    $currentTheme = $themePreference->current();
    $currentFontSize = $fontSizePreference->current();
    $themeOptions = [
        'sun-moon' => \Simplysmart\Polygon\Enums\ColorTheme::Auto,
        'sun' => \Simplysmart\Polygon\Enums\ColorTheme::Light,
        'moon' => \Simplysmart\Polygon\Enums\ColorTheme::Dark,
    ];
    $contrastOptions = [
        'standard' => ['icon' => 'sun-moon', 'label' => text('prelaunch.accessibility.contrast_standard'), 'description' => text('prelaunch.accessibility.contrast_standard_description')],
        \Simplysmart\Polygon\Enums\ColorTheme::Wcag->value => ['icon' => 'eye', 'label' => \Simplysmart\Polygon\Enums\ColorTheme::Wcag->label(), 'description' => text('prelaunch.accessibility.contrast_wcag_description')],
        \Simplysmart\Polygon\Enums\ColorTheme::WcagContrast->value => ['icon' => 'contrast', 'label' => \Simplysmart\Polygon\Enums\ColorTheme::WcagContrast->label(), 'description' => text('prelaunch.accessibility.contrast_wcag_contrast_description')],
    ];
    $currentContrast = array_key_exists($currentTheme->value, $contrastOptions) ? $currentTheme->value : 'standard';
    $paletteOptions = [];
    foreach (\Simplysmart\Polygon\Enums\ColorTheme::cases() as $paletteCase) {
        if ($paletteCase->isPalette()) {
            $paletteOptions[$paletteCase->value] = $paletteCase;
        }
    }
@endphp
<header class="pg-prelaunch__header">
    <div class="pg-prelaunch__identity">
        <a href="{{ route('polygon.home') }}" class="pg-prelaunch__brand" aria-label="{{ text('prelaunch.footer.home_aria') }}"><x-polygon::brand-logo style="height:1.75rem;width:auto" /></a>
        <span class="pg-badge pg-prelaunch__live"><span class="pg-prelaunch__dot" aria-hidden="true"></span>{{ text('prelaunch.badge') }}</span>
    </div>
    <div class="pg-prelaunch__nav">
        <fieldset class="pg-prelaunch__theme" data-pg-theme-switch data-pg-theme-cookie="{{ \Simplysmart\Polygon\View\ColorThemePreference::COOKIE }}" hidden>
            <legend class="pg-prelaunch__sr-only">{{ text('prelaunch.theme.legend') }}</legend>
            <span class="pg-prelaunch__theme-thumb" aria-hidden="true"></span>
            @foreach ($themeOptions as $themeIcon => $themeOption)
                <label class="pg-prelaunch__theme-option" title="{{ $themeOption->label() }}">
                    <input type="radio" class="pg-prelaunch__app-input" name="pg-theme" value="{{ $themeOption->value }}" @checked($themeOption === $currentTheme)>
                    {!! $icon($themeIcon, 'pg-icon') !!}
                    <span class="pg-prelaunch__sr-only">{{ $themeOption->label() }}</span>
                </label>
            @endforeach
        </fieldset>

        <div class="pg-prelaunch__a11y" data-pg-a11y-menu data-pg-theme-cookie="{{ \Simplysmart\Polygon\View\ColorThemePreference::COOKIE }}" data-pg-size-cookie="{{ \Simplysmart\Polygon\View\FontSizePreference::COOKIE }}" hidden>
            <button type="button" class="pg-prelaunch__a11y-button" data-pg-a11y-toggle aria-expanded="false" aria-controls="pg-a11y-panel" title="{{ text('prelaunch.accessibility.title') }}">
                {!! $accessibilityIcon('pg-icon pg-prelaunch__a11y-icon') !!}
                <span class="pg-prelaunch__sr-only">{{ text('prelaunch.accessibility.title') }}</span>
                {!! $icon('chevron-down', 'pg-icon pg-prelaunch__a11y-chevron') !!}
            </button>

            <div class="pg-prelaunch__form pg-prelaunch__a11y-panel" id="pg-a11y-panel" data-pg-a11y-panel role="group" aria-labelledby="pg-a11y-title" hidden>
                <div class="pg-prelaunch__form-head">
                    <span class="pg-prelaunch__form-icon">{!! $accessibilityIcon('pg-icon') !!}</span>
                    <div class="pg-prelaunch__form-titles">
                        <h2 id="pg-a11y-title">{{ text('prelaunch.accessibility.title') }}</h2>
                        <p>{{ text('prelaunch.accessibility.subtitle') }}</p>
                    </div>
                    <button type="button" class="pg-prelaunch__close" data-pg-a11y-close aria-label="{{ text('prelaunch.accessibility.close') }}">{!! $icon('x', 'pg-icon') !!}</button>
                </div>
                <div class="pg-prelaunch__form-wait">
                    <span>{{ text('prelaunch.accessibility.strip') }}</span>
                </div>
                <div class="pg-prelaunch__form-content">
                    <div class="pg-prelaunch__form-body">
                        <fieldset class="pg-prelaunch__apps">
                            <legend>{{ text('prelaunch.accessibility.font_size') }}</legend>
                            <div class="pg-prelaunch__a11y-sizes">
                                @foreach (\Simplysmart\Polygon\Enums\FontSize::cases() as $fontSize)
                                    <label class="pg-prelaunch__app pg-prelaunch__app--stacked">
                                        <input type="radio" class="pg-prelaunch__app-input" name="pg-font-size" value="{{ $fontSize->value }}" @checked($fontSize === $currentFontSize)>
                                        <span class="pg-prelaunch__app-icon pg-prelaunch__a11y-glyph pg-prelaunch__a11y-glyph--{{ $fontSize->value }}" aria-hidden="true">{{ mb_strtoupper($fontSize->value) }}</span>
                                        <span class="pg-prelaunch__app-desc">{{ $fontSize->label() }}</span>
                                    </label>
                                @endforeach
                            </div>
                        </fieldset>
                        <fieldset class="pg-prelaunch__apps">
                            <legend>{{ text('prelaunch.accessibility.contrast') }}</legend>
                            <div class="pg-prelaunch__apps-grid">
                                @foreach ($contrastOptions as $contrastValue => $contrast)
                                    <label class="pg-prelaunch__app">
                                        <input type="radio" class="pg-prelaunch__app-input" name="pg-contrast" value="{{ $contrastValue }}" @checked($contrastValue === $currentContrast)>
                                        <span class="pg-prelaunch__app-check" aria-hidden="true">{!! $icon('check', 'pg-icon') !!}</span>
                                        <span class="pg-prelaunch__app-icon">{!! $icon($contrast['icon'], 'pg-icon') !!}</span>
                                        <span class="pg-prelaunch__app-text">
                                            <span class="pg-prelaunch__app-name">{{ $contrast['label'] }}</span>
                                            <span class="pg-prelaunch__app-desc">{{ $contrast['description'] }}</span>
                                        </span>
                                    </label>
                                @endforeach
                            </div>
                        </fieldset>
                        @if ($themeDefaults->showSwitcher())
                            <fieldset class="pg-prelaunch__apps">
                                <legend>{{ text('prelaunch.accessibility.theme') }}</legend>
                                <p class="pg-prelaunch__apps-note">{{ text('prelaunch.accessibility.theme_note') }}</p>
                                <div class="pg-prelaunch__apps-grid">
                                    @foreach ($paletteOptions as $paletteValue => $palette)
                                        <label class="pg-prelaunch__app">
                                            <input type="radio" class="pg-prelaunch__app-input" name="pg-palette" value="{{ $paletteValue }}" @checked($paletteValue === $currentTheme->value)>
                                            <span class="pg-prelaunch__app-check" aria-hidden="true">{!! $icon('check', 'pg-icon') !!}</span>
                                            <span class="pg-prelaunch__app-icon pg-prelaunch__app-icon--swatches" aria-hidden="true">
                                                @foreach ($palette->swatches() ?? [] as $swatch)
                                                    <span style="background:{{ $swatch }}"></span>
                                                @endforeach
                                            </span>
                                            <span class="pg-prelaunch__app-text">
                                                <span class="pg-prelaunch__app-name">{{ $palette->label() }}</span>
                                            </span>
                                        </label>
                                    @endforeach
                                </div>
                            </fieldset>
                        @endif
                    </div>
                </div>
                <div class="pg-prelaunch__form-foot">
                    <button type="button" class="pg-prelaunch__cancel" data-pg-a11y-reset>{!! $icon('rotate-ccw', 'pg-icon') !!}{{ text('prelaunch.accessibility.reset') }}</button>
                    <button type="button" class="pg-button" data-pg-a11y-close>{!! $icon('check', 'pg-icon') !!}{{ text('prelaunch.accessibility.done') }}</button>
                </div>
            </div>
        </div>
    </div>
</header>
