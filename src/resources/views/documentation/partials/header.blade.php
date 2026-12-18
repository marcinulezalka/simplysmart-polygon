{{-- Górny pasek aplikacji M3 (`.pg-top-app-bar`): przycisk szuflady ze spisem (do 840 px, tylko z JS), nazwa aplikacji, zakładki
systemów ($tabs, M3 primary tabs), konto, wylogowanie, tryb koloru i rozmiar tekstu (wymagają JS, więc ukryte bez niego).
Dokumentacja jest publiczna (Http\DocumentationRoutes, poziom Public) — gość nie ma konta strefy, więc widzi tylko
motyw/rozmiar czcionki i link do logowania zamiast ustawień konta/wylogowania. --}}
@inject('currentZone', \Simplysmart\Polygon\Contracts\CurrentZone::class)
<header class="pg-doc__header pg-top-app-bar" data-pg-doc-header>
    <button class="pg-doc__menu pg-icon-button" type="button" data-pg-doc-menu aria-controls="pg-doc-index" aria-expanded="false" aria-label="{{ text('polygon::documentation.index') }}" title="{{ text('polygon::documentation.index') }}" hidden><svg class="pg-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" focusable="false" aria-hidden="true"><path d="M4 6h16M4 12h16M4 18h16" /></svg></button>
    <span class="pg-doc__brand pg-title-large">{{ config('app.name') }}</span>
    <nav class="pg-doc__tabs pg-tabs" aria-label="{{ text('polygon::documentation.tabs') }}">
        @foreach (\Simplysmart\Polygon\Documentation\DocumentationSystem::cases() as $tab)
            <a class="pg-doc__tab pg-tabs__tab" href="{{ $tabs[$tab->value] }}" @if ($tab === $system) aria-current="true" @endif>{{ $tab->label() }}</a>
        @endforeach
    </nav>
    <div class="pg-doc__settings" data-pg-doc-settings @if (Route::has('polygon.account.appearance')) data-pg-appearance-url="{{ route('polygon.account.appearance') }}" data-pg-appearance-token="{{ csrf_token() }}" @endif hidden>
        <label class="pg-doc__select">
            <span class="pg-visually-hidden">{{ text('polygon::documentation.theme') }}</span>
            <select data-pg-doc-preference="theme" data-pg-doc-cookie="{{ \Simplysmart\Polygon\View\ColorThemePreference::COOKIE }}">
                @foreach (\Simplysmart\Polygon\Enums\ColorTheme::cases() as $option)
                    <option value="{{ $option->value }}" @selected($option === $themePreference->current())>{{ $option->label() }}</option>
                @endforeach
            </select>
        </label>
        <label class="pg-doc__select">
            <span class="pg-visually-hidden">{{ text('polygon::documentation.font_size') }}</span>
            <select data-pg-doc-preference="fontSize" data-pg-doc-cookie="{{ \Simplysmart\Polygon\View\FontSizePreference::COOKIE }}">
                @foreach (\Simplysmart\Polygon\Enums\FontSize::cases() as $option)
                    <option value="{{ $option->value }}" @selected($option === $fontSizePreference->current())>{{ $option->label() }}</option>
                @endforeach
            </select>
        </label>
        @auth($currentZone->get()->guard)
            <a class="pg-button pg-button--text" href="{{ route('polygon.account.security') }}">{{ text('account.security_title') }}</a>
            <form method="POST" action="{{ route('polygon.auth.logout') }}">
                @csrf
                <button class="pg-button pg-button--tonal" type="submit">{{ text('sign_in.sign_out') }}</button>
            </form>
        @else
            <a class="pg-button pg-button--text" href="{{ route($currentZone->get()->routeName('auth.login')) }}">{{ text('sign_in.sign_in') }}</a>
        @endauth
    </div>
</header>
