{{-- Layout panelu zarządzania strefy `polygon` w Material Design 3 (resources/scss/polygon/panel.scss): górny pasek aplikacji
(przycisk szuflady, nazwa aplikacji, tryb koloru i rozmiar tekstu, bezpieczeństwo konta, wylogowanie) i szuflada nawigacji
z sekcjami, które konto może otworzyć (Panel\PanelScreen: $navigation; ekran konta bez tych danych, np. profil, dostaje je
z PanelScreen tutaj), awatar konta z odnośnikiem do profilu. Klasy okna M3: do 840 px szuflada modalna z przycisku
w pasku (z JS; bez JS stoi nad treścią), od 840 px stała obok treści. Sekcje: `title` (nagłówek strony i <title>), `content`; komunikat wyniku
(Http\StatusMessage) i pierwszy błąd walidacji nad treścią. --}}
@inject('themePreference', \Simplysmart\Polygon\View\ColorThemePreference::class)
@inject('fontSizePreference', \Simplysmart\Polygon\View\FontSizePreference::class)
@inject('panelScreen', \Simplysmart\Polygon\Panel\PanelScreen::class)
@php($navigation ??= $panelScreen->data(request())['navigation'])
@php($panelAvatar = $panelScreen->avatar())
@php($panelAccountName = $panelScreen->accountName())
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" data-theme="{{ $themePreference->current()->value }}" data-font-size="{{ $fontSizePreference->current()->value }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <title>@yield('title') — {{ config('app.name') }}</title>
    @include('polygon::partials.favicons')
    @packageAssets('polygon', \Simplysmart\Polygon\Panel\PanelAssets::ENTRIES)
</head>
<body class="pg-body pg-panel">
    <a class="pg-skip-link" href="#pg-panel-content">{{ text('polygon::panel.skip') }}</a>
    <header class="pg-top-app-bar pg-panel__bar" data-pg-panel-bar>
        <button class="pg-panel__menu pg-icon-button" type="button" data-pg-panel-menu aria-controls="pg-panel-nav" aria-expanded="false" aria-label="{{ text('polygon::panel.navigation') }}" title="{{ text('polygon::panel.navigation') }}" hidden><x-polygon::icon name="menu" /></button>
        <a class="pg-panel__brand pg-title-large" href="{{ route('polygon.' . \Simplysmart\Polygon\Panel\PanelNavigation::DASHBOARD) }}">{{ config('app.name') }}</a>
        @if (Route::has('polygon.search'))
            <form class="pg-panel__search" method="GET" action="{{ route('polygon.search') }}" role="search">
                <label class="pg-panel__search-field">
                    <x-polygon::icon name="search" />
                    <span class="pg-visually-hidden">{{ text('polygon::panel.search.field') }}</span>
                    <input class="pg-panel__search-input" type="search" name="q" value="{{ request()->routeIs('polygon.search') ? request()->string('q') : '' }}" maxlength="100" autocomplete="off" placeholder="{{ text('polygon::panel.search.placeholder') }}">
                </label>
            </form>
        @endif
        <div class="pg-top-app-bar__actions pg-panel__actions">
            <div class="pg-panel__settings" data-pg-panel-settings @if (Route::has('polygon.account.appearance')) data-pg-appearance-url="{{ route('polygon.account.appearance') }}" data-pg-appearance-token="{{ csrf_token() }}" @endif hidden>
                <label class="pg-panel__select">
                    <span class="pg-visually-hidden">{{ text('polygon::documentation.theme') }}</span>
                    <select data-pg-panel-preference="theme" data-pg-panel-cookie="{{ \Simplysmart\Polygon\View\ColorThemePreference::COOKIE }}">
                        @foreach (\Simplysmart\Polygon\Enums\ColorTheme::cases() as $option)
                            <option value="{{ $option->value }}" @selected($option === $themePreference->current())>{{ $option->label() }}</option>
                        @endforeach
                    </select>
                </label>
                <label class="pg-panel__select">
                    <span class="pg-visually-hidden">{{ text('polygon::documentation.font_size') }}</span>
                    <select data-pg-panel-preference="fontSize" data-pg-panel-cookie="{{ \Simplysmart\Polygon\View\FontSizePreference::COOKIE }}">
                        @foreach (\Simplysmart\Polygon\Enums\FontSize::cases() as $option)
                            <option value="{{ $option->value }}" @selected($option === $fontSizePreference->current())>{{ $option->label() }}</option>
                        @endforeach
                    </select>
                </label>
            </div>
            <a class="pg-icon-button" href="{{ route('polygon.account.security') }}" aria-label="{{ text('account.security_title') }}" title="{{ text('account.security_title') }}"><x-polygon::icon name="shield" /></a>
            @if (Route::has('polygon.account.profile'))
                <a class="pg-panel__account" href="{{ route('polygon.account.profile') }}" title="{{ text('account.profile.title') }}" @if (request()->routeIs('polygon.account.profile')) aria-current="page" @endif><x-polygon::avatar :initials="$panelAvatar->initials" :photo="$panelAvatar->photo" :color="$panelAvatar->color" :label="text('account.profile.title') . ': ' . $panelAccountName" /></a>
            @endif
            <form method="POST" action="{{ route('polygon.auth.logout') }}">
                @csrf
                <button class="pg-icon-button" type="submit" aria-label="{{ text('sign_in.sign_out') }}" title="{{ text('sign_in.sign_out') }}"><x-polygon::icon name="logout" /></button>
            </form>
        </div>
    </header>
    <div class="pg-panel__columns">
        <nav class="pg-panel__nav pg-nav-drawer" id="pg-panel-nav" aria-label="{{ text('polygon::panel.navigation') }}">
            @foreach ($navigation as $group => $items)
                <h2 class="pg-nav-drawer__headline">{{ $group }}</h2>
                <ul class="pg-nav-drawer__list">
                    @foreach ($items as $section)
                        <li><a class="pg-nav-drawer__item" href="{{ $section->url }}" @if ($section->current) aria-current="page" @endif><x-polygon::icon :name="$section->item->icon" />{{ $section->item->label }}</a></li>
                    @endforeach
                </ul>
            @endforeach
        </nav>
        <main class="pg-panel__main" id="pg-panel-content" tabindex="-1">
            <h1 class="pg-panel__title pg-headline-medium">@yield('title')</h1>
            @if (session(\Simplysmart\Polygon\Http\StatusMessage::KEY))
                <div class="pg-panel__message pg-alert pg-alert--success" role="status"><x-polygon::icon name="check" /><p>{{ session(\Simplysmart\Polygon\Http\StatusMessage::KEY) }}</p></div>
            @endif
            @if ($errors->any())
                <div class="pg-panel__message pg-alert pg-alert--danger" role="alert"><x-polygon::icon name="alert" /><p>{{ $errors->first() }}</p></div>
            @endif
            @yield('content')
        </main>
    </div>
</body>
</html>
