{{-- Skaner dokumentów kamerą stacji — komponent bazowy dla każdej strefy (docs/strefy.md → „Skaner dokumentów”): przycisk
„Skanuj kamerą” i okno <dialog> z podglądem zatwierdzonej kamery tej stacji (Scanner\ScannerAccess; przy kilku — lista
wyboru), zdjęciami kolejnych stron (miniatury z obrotem i usuwaniem) i „Zapisz PDF”. Zachowanie — resources/js/scanner.js
(`initScanner()` z wejścia JS strefy), układ — resources/scss/scanner.scss (Scanner\ScannerAssets::ENTRIES), kolory daje
strefa. PDF składa serwer (POST Http\AccountRoutes::SCANNER, Scanner\ScannedDocument) i wraca do przeglądarki: skrypt
wysyła z korzenia zdarzenie `pg-scanner:pdf` (detail.file — File `<name>.pdf`), a gdy nikt go nie anuluje, plik się
pobiera. Bez zatwierdzonej kamery na stacji: krótka wskazówka z odnośnikiem do sekcji urządzeń ($hint = false — nic).
Props: $name — nazwa pliku PDF bez rozszerzenia (domyślnie Scanner\ScanPages::DEFAULT_NAME), $hint. Atrybuty przechodzą
na korzeń. --}}
@inject('scannerAccess', \Simplysmart\Polygon\Scanner\ScannerAccess::class)
@inject('scannerPages', \Simplysmart\Polygon\Scanner\ScanPages::class)
@inject('scannerZone', \Simplysmart\Polygon\Contracts\CurrentZone::class)
@inject('scannerSecurityPage', \Simplysmart\Polygon\Http\SecurityPage::class)
@props([
    'name' => \Simplysmart\Polygon\Scanner\ScanPages::DEFAULT_NAME,
    'hint' => true,
])
@php
    $zone = $scannerZone->get();
    $cameras = $scannerAccess->cameras(request());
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
        <button class="pg-scanner__open" type="button" data-pg-scanner-open>{{ text('polygon::scanner.open') }}</button>
        <dialog class="pg-scanner__dialog" aria-labelledby="{{ $attributes->get('id', 'pg-scanner') }}-title" data-pg-scanner-dialog>
            <div class="pg-scanner__panel">
                <h2 class="pg-scanner__title" id="{{ $attributes->get('id', 'pg-scanner') }}-title">{{ text('polygon::scanner.title') }}</h2>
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
                    <button class="pg-scanner__close" type="button" data-pg-scanner-close>{{ text('polygon::scanner.close') }}</button>
                </div>
                <ol class="pg-scanner__pages" aria-label="{{ text('polygon::scanner.pages', ['count' => '0']) }}" data-pg-scanner-pages></ol>
            </div>
        </dialog>
    </div>
@endif
