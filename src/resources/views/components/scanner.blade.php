{{-- Skaner dokumentów kamerą stacji — komponent bazowy dla każdej strefy (docs/strefy.md → „Skaner dokumentów”): przycisk
„Kamera” pokazuje w tym samym miejscu podgląd zatwierdzonej kamery tej stacji (Scanner\ScannerAccess; przy kilku — lista
wyboru), zdjęcia kolejnych stron (miniatury z obrotem i usuwaniem) i „Zapisz PDF”; „Plik” zamyka kamerę i wraca do
widoku sprzed otwarcia. Nie jest oknem modalnym — zachowanie (resources/js/scanner.js, `initScanner()`) tylko przełącza
`hidden` między przyciskiem otwarcia a widokiem kamery, więc mieści się w miejscu, które daje mu strefa (np. zamiast
własnej strefy upuszczania plików). Opcjonalny atrybut `data-swap` (dowolny selektor CSS, przechodzi na korzeń jak
każdy inny atrybut) wskazuje element strefy chowany na czas otwartej kamery i przywracany po zamknięciu. Układ —
resources/scss/scanner.scss (Scanner\ScannerAssets::ENTRIES), kolory daje strefa. PDF składa serwer (POST
Http\AccountRoutes::SCANNER, Scanner\ScannedDocument) i wraca do przeglądarki: skrypt wysyła z korzenia zdarzenie
`pg-scanner:pdf` (detail.file — File `<name>.pdf`), a gdy nikt go nie anuluje, plik się pobiera. Bez zatwierdzonej
kamery na stacji: krótka wskazówka z odnośnikiem do sekcji urządzeń ($hint = false — nic). $qr = true odczytuje kod QR
w kadrze kamery (przeglądarki ze Shape Detection API — bez niego nic się nie dzieje) i, przy pierwszym odczytanym
kodzie, podmienia nim nazwę pliku zamiast $name (do zamknięcia kamery; kolejne strony tego samego dokumentu nie
nadpisują już raz znalezionej nazwy). Props: $name — nazwa pliku PDF bez rozszerzenia (domyślnie
Scanner\ScanPages::DEFAULT_NAME), $hint, $qr (domyślnie false). Atrybuty przechodzą na korzeń. --}}
@inject('scannerAccess', \Simplysmart\Polygon\Scanner\ScannerAccess::class)
@inject('scannerPages', \Simplysmart\Polygon\Scanner\ScanPages::class)
@inject('scannerZone', \Simplysmart\Polygon\Contracts\CurrentZone::class)
@inject('scannerSecurityPage', \Simplysmart\Polygon\Http\SecurityPage::class)
@props([
    'name' => \Simplysmart\Polygon\Scanner\ScanPages::DEFAULT_NAME,
    'hint' => true,
    'qr' => false,
])
@php
    $zone = $scannerZone->get();
    $cameras = $scannerAccess->cameras(request());
    $scannerIcons = \Simplysmart\Polygon\Icons\IconifyCollection::load(\Simplysmart\Polygon\Providers\PolygonServiceProvider::ROOT . '/resources/icons/lucide.json');
@endphp
@if ($cameras === [])
    @if ($hint)
        <p {{ $attributes->class(['pg-scanner__hint']) }}>
            {{ text('polygon::scanner.unavailable') }}
            <a href="{{ $scannerSecurityPage->url($zone, \Simplysmart\Polygon\Http\AccountRoutes::SECTION_DEVICES) }}">{{ text('polygon::scanner.unavailable_link') }}</a>
        </p>
    @endif
@else
    <div {{ $attributes->class(['pg-scanner']) }} data-pg-scanner
        data-url="{{ route($zone->routeName(\Simplysmart\Polygon\Http\AccountRoutes::SCANNER)) }}"
        data-token="{{ csrf_token() }}"
        data-name="{{ $name }}"
        data-max-pages="{{ $scannerPages->maxPages() }}"
        @if ($qr) data-qr="true" @endif
        data-text-qr-found="{{ text('polygon::scanner.qr_found') }}"
        data-text-page="{{ text('polygon::scanner.page') }}"
        data-text-pages="{{ text('polygon::scanner.pages') }}"
        data-text-rotate="{{ text('polygon::scanner.rotate') }}"
        data-text-remove="{{ text('polygon::scanner.remove') }}"
        data-text-starting="{{ text('polygon::scanner.starting') }}"
        data-text-saving="{{ text('polygon::scanner.saving') }}"
        data-text-saved="{{ text('polygon::scanner.saved') }}"
        data-text-max-pages="{{ text('polygon::scanner.max_pages') }}"
        data-text-denied="{{ text('polygon::scanner.denied') }}"
        data-text-camera-missing="{{ text('polygon::scanner.camera_missing') }}"
        data-text-camera-failed="{{ text('polygon::scanner.camera_failed') }}"
        data-text-save-failed="{{ text('polygon::scanner.save_failed') }}">
        <button class="pg-scanner__open" type="button" data-pg-scanner-open>
            {!! $scannerIcons->svg('camera', ['class' => 'pg-scanner__icon', 'aria-hidden' => 'true', 'focusable' => 'false']) !!}
            <span>{{ text('polygon::scanner.open') }}</span>
        </button>
        <div class="pg-scanner__view" hidden data-pg-scanner-view>
            <label class="pg-scanner__camera" @if (count($cameras) < 2) hidden @endif>
                <span>{{ text('polygon::scanner.camera') }}</span>
                <select data-pg-scanner-camera>
                    @foreach ($cameras as $camera)
                        <option value="{{ $camera->hardwareId }}">{{ $camera->name }}</option>
                    @endforeach
                </select>
            </label>
            <video class="pg-scanner__video" autoplay playsinline muted data-pg-scanner-video></video>
            <p class="pg-scanner__status" role="status" data-pg-scanner-status></p>
            <div class="pg-scanner__actions">
                <button class="pg-scanner__snap" type="button" data-pg-scanner-snap>{{ text('polygon::scanner.snap') }}</button>
                <button class="pg-scanner__save" type="button" data-pg-scanner-save disabled>{{ text('polygon::scanner.save') }} (<span data-pg-scanner-count>0</span>)</button>
                <button class="pg-scanner__close" type="button" data-pg-scanner-close>
                    {!! $scannerIcons->svg('file-text', ['class' => 'pg-scanner__icon', 'aria-hidden' => 'true', 'focusable' => 'false']) !!}
                    <span>{{ text('polygon::scanner.close') }}</span>
                </button>
            </div>
            <ol class="pg-scanner__pages" aria-label="{{ text('polygon::scanner.pages', ['count' => '0']) }}" data-pg-scanner-pages></ol>
        </div>
    </div>
@endif
