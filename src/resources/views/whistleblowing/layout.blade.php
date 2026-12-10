{{-- Układ publicznych stron kanału zgłoszeń sygnalistów (Http\Controllers\Whistleblowing\ReportController) w Material
Design 3, jak strony dokumentów prawnych: górny pasek z nazwą aplikacji, treść. Sekcje: `title`, `content`. --}}
@inject('themePreference', \Simplysmart\Polygon\View\ColorThemePreference::class)
@inject('fontSizePreference', \Simplysmart\Polygon\View\FontSizePreference::class)
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" data-theme="{{ $themePreference->current()->value }}" data-font-size="{{ $fontSizePreference->current()->value }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <title>@yield('title') — {{ config('app.name') }}</title>
    @packageAssets('polygon', \Simplysmart\Polygon\Theme\ThemeAssets::DOCUMENT)
</head>
<body class="pg-body pg-legal-page">
    <a class="pg-skip-link" href="#pg-whistleblowing">{{ text('polygon::legal.page.skip') }}</a>
    <header class="pg-top-app-bar pg-legal__bar">
        <a class="pg-legal__brand pg-title-large" href="{{ url('/') }}">{{ config('app.name') }}</a>
    </header>
    <main class="pg-legal" id="pg-whistleblowing" tabindex="-1">
        <header class="pg-legal__header">
            <span class="pg-legal__icon"><x-polygon::icon name="shield-check" /></span>
            <div><h1 class="pg-headline-large pg-legal__title">@yield('title')</h1></div>
        </header>
        @if ($errors->any())
            <div class="pg-legal__intro" role="alert">
                @foreach ($errors->all() as $error)
                    <p class="pg-body-large">{{ $error }}</p>
                @endforeach
            </div>
        @endif
        @yield('content')
    </main>
</body>
</html>
