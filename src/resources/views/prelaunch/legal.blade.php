{{-- Dokument prawny strony startowej Polygon (`polygon.privacy`, `polygon.cookies`, Http\Controllers\Prelaunch\ShowLegalDocumentController):
polityka prywatności albo polityka cookies w układzie strony startowej (nagłówek, stopka, zgoda na cookies). Sekcje i liczba
akapitów z Prelaunch\LegalDocument::sections(), treść z lang `prelaunch.legal.<dokument>.*`; polityka cookies dokłada dane
z kodu — kategorie zgód (Consent\ConsentCategory), tabelę ciasteczek (Consent\KnownCookie), przycisk ustawień i instrukcje
przeglądarek (Consent\BrowserCookieHelp, kotwica `#browser` z okna „Ustawienia cookies”). --}}
@inject('themePreference', \Simplysmart\Polygon\View\ColorThemePreference::class)
@inject('fontSizePreference', \Simplysmart\Polygon\View\FontSizePreference::class)
@php
    /** @var \Simplysmart\Polygon\Prelaunch\LegalDocument $document */
    /** @var array{controller: string, email: string} $replace */
    $icons = \Simplysmart\Polygon\Icons\IconifyCollection::load(\Simplysmart\Polygon\Providers\PolygonServiceProvider::ROOT . '/resources/icons/lucide.json');
    $icon = static fn (string $name, string $class) => $icons->svg($name, ['class' => $class, 'aria-hidden' => 'true', 'focusable' => 'false']);
    $prefix = 'prelaunch.legal.' . $document->value;
    $crossLinks = [
        'privacy.cookies' => \Simplysmart\Polygon\Prelaunch\LegalDocument::Cookies,
        'cookies.what' => \Simplysmart\Polygon\Prelaunch\LegalDocument::Privacy,
    ];
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" data-theme="{{ $themePreference->current()->value }}" data-font-size="{{ $fontSizePreference->current()->value }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="description" content="{{ text($prefix . '.lead') }}">
    <title>{{ $document->title() }} — Polygon</title>
    @packageAssets('polygon', \Simplysmart\Polygon\Theme\ThemeAssets::PRELAUNCH)
</head>
<body class="pg-body pg-prelaunch-page">
    <div class="pg-prelaunch">
        <div class="pg-site-sheet">
        @include('polygon::prelaunch.partials.header')

        <main class="pg-prelaunch__document">
            <a href="{{ route('polygon.home') }}" class="pg-prelaunch__back">{!! $icon('arrow-left', 'pg-icon') !!}{{ text('prelaunch.legal.back') }}</a>

            <article class="pg-prelaunch__article" aria-labelledby="pg-legal-title">
                <header class="pg-prelaunch__article-head">
                    <span class="pg-prelaunch__eyebrow">{!! $icon($document->icon(), 'pg-icon') !!}Polygon</span>
                    <h1 class="pg-prelaunch__article-title" id="pg-legal-title">{{ $document->title() }}</h1>
                    <p class="pg-prelaunch__article-lead">{{ text($prefix . '.lead') }}</p>
                    <p class="pg-prelaunch__article-updated">{{ text('prelaunch.legal.updated', ['date' => local_date(\Simplysmart\Polygon\Prelaunch\LegalDocument::UPDATED_AT)]) }}</p>
                </header>

                @foreach ($document->sections() as $section => $shape)
                    <section class="pg-prelaunch__article-section" id="{{ $section }}" aria-labelledby="pg-legal-{{ $section }}">
                        <h2 id="pg-legal-{{ $section }}">{{ text($prefix . '.' . $section . '.heading') }}</h2>

                        @for ($i = 1; $i <= $shape['paragraphs']; $i++)
                            <p>{{ text($prefix . '.' . $section . '.p' . $i, $replace) }}</p>

                            @if ($i === 1 && $shape['items'] > 0)
                                <ul>
                                    @for ($item = 1; $item <= $shape['items']; $item++)
                                        <li>{{ text($prefix . '.' . $section . '.items.' . $item, $replace) }}</li>
                                    @endfor
                                </ul>
                            @endif
                        @endfor

                        @if (isset($crossLinks[$document->value . '.' . $section]))
                            <p><a href="{{ route($crossLinks[$document->value . '.' . $section]->routeName()) }}">{{ $crossLinks[$document->value . '.' . $section]->title() }}</a></p>
                        @endif

                        @if ($document === \Simplysmart\Polygon\Prelaunch\LegalDocument::Cookies)
                            @switch($section)
                                @case('categories')
                                    <dl class="pg-prelaunch__article-categories">
                                        @foreach (\Simplysmart\Polygon\Consent\ConsentCategory::cases() as $category)
                                            <div>
                                                <dt>{!! $icon($category->icon(), 'pg-icon') !!}{{ $category->label() }}@if ($category->isRequired()) <span class="pg-badge">{{ text('prelaunch.consent.always_on') }}</span>@endif</dt>
                                                <dd>{{ $category->description() }}</dd>
                                            </div>
                                        @endforeach
                                    </dl>
                                    @break
                                @case('list')
                                    <div class="pg-prelaunch__article-table">
                                        <table>
                                            <thead>
                                                <tr>
                                                    <th scope="col">{{ text('prelaunch.cookies.name') }}</th>
                                                    <th scope="col">{{ text('prelaunch.cookies.purpose_heading') }}</th>
                                                    <th scope="col">{{ text('prelaunch.cookies.lifetime_heading') }}</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                @foreach (\Simplysmart\Polygon\Consent\KnownCookie::cases() as $cookie)
                                                    <tr>
                                                        <th scope="row"><code>{{ $cookie->cookieName(app(\Illuminate\Config\Repository::class)) }}</code></th>
                                                        <td>{{ $cookie->purpose() }}</td>
                                                        <td>{{ $cookie->lifetime() }}</td>
                                                    </tr>
                                                @endforeach
                                            </tbody>
                                        </table>
                                    </div>
                                    @break
                                @case('manage')
                                    <p><button type="button" class="pg-button" data-pg-consent-open hidden>{!! $icon('settings-2', 'pg-icon') !!}{{ text('prelaunch.consent.open_settings') }}</button></p>
                                    @break
                                @case('browser')
                                    <ul class="pg-prelaunch__article-links">
                                        @foreach (\Simplysmart\Polygon\Consent\BrowserCookieHelp::cases() as $browser)
                                            <li><a href="{{ $browser->url() }}" target="_blank" rel="noopener noreferrer">{{ $browser->value }}{!! $icon('external-link', 'pg-icon') !!}<span class="pg-prelaunch__sr-only">{{ text('prelaunch.legal.external') }}</span></a></li>
                                        @endforeach
                                    </ul>
                                    @break
                            @endswitch
                        @endif
                    </section>
                @endforeach
            </article>
        </main>
        </div>

        @include('polygon::prelaunch.partials.footer')

        @include('polygon::prelaunch.partials.consent')
    </div>
</body>
</html>
