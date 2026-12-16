{{-- Ikony strefy `polygon` w <head> (Theme\FaviconAssets::FAVICONS z public/ paczki: SVG, PNG 32 px i ikona ekranu głównego
iOS) — layouts.panel i layouts.sign-in. --}}
@foreach (\Simplysmart\Polygon\Theme\FaviconAssets::FAVICONS as $faviconFile => $favicon)
    <link rel="{{ $favicon['rel'] }}" type="{{ $favicon['type'] }}"@isset($favicon['sizes']) sizes="{{ $favicon['sizes'] }}"@endisset href="{{ asset(\Simplysmart\Polygon\Assets\PackageAssets::PUBLIC_DIRECTORY . '/' . \Simplysmart\Polygon\Zones\PolygonZone::NAME . '/' . $faviconFile) }}">
@endforeach
