{{-- Layout dokumentacji (Wiki, Docs, Preview) w Material Design 3: górny pasek (zawsze żywy, partials/header) i
`$columns` — gotowy HTML `.pg-doc__columns` (spis bazowy, treść, spis treści strony; trzy kolumny, układ zależy od
klasy okna M3, resources/scss/documentation/app.scss), dostarczony przez Contracts\DocumentationColumnsRenderer —
domyślnie czytany ze statycznego artefaktu (`wiki:export`), żywo renderowany tylko z `simplysmart/wiki`. Zmienne:
$title, $system, $tabs (Http\Controllers\Documentation\DocumentationResponse), $columns. --}}
@inject('themePreference', \Simplysmart\Polygon\View\ColorThemePreference::class)
@inject('fontSizePreference', \Simplysmart\Polygon\View\FontSizePreference::class)
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" data-theme="{{ $themePreference->current()->value }}" data-font-size="{{ $fontSizePreference->current()->value }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <title>{{ $title }} — {{ $system->label() }} — {{ config('app.name') }}</title>
    @packageAssets('polygon', \Simplysmart\Polygon\Documentation\DocumentationAssets::ENTRIES)
</head>
<body class="pg-body pg-doc" data-pg-doc-copy="{{ text('polygon::documentation.copy') }}" data-pg-doc-copied="{{ text('polygon::documentation.copied') }}">
    <a class="pg-skip-link" href="#pg-doc-content">{{ text('polygon::documentation.skip') }}</a>
    @include('polygon::documentation.partials.header')
    {!! $columns !!}
</body>
</html>
