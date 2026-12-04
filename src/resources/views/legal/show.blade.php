{{-- Publiczna strona dokumentu prawnego w Material Design 3 (Http\Controllers\Legal\ShowLegalDocumentController): górny pasek
z nazwą aplikacji, tytuł z ikoną dokumentu, wersja i data publikacji (starsza wersja — z odnośnikiem do bieżącej), wstęp,
spis treści z nagłówków sekcji, treść z Markdown (Legal\LegalDocumentHtml), wcześniejsze wersje i pozostałe opublikowane
dokumenty. $type: Enums\LegalDocumentType, $document: Models\LegalDocument, $isCurrent, $title, $html, $toc: list<array{id,
label}>, $versions: list<Models\LegalDocument>, $related: list<Enums\LegalDocumentType>. --}}
@inject('themePreference', \Simplysmart\Polygon\View\ColorThemePreference::class)
@inject('fontSizePreference', \Simplysmart\Polygon\View\FontSizePreference::class)
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" data-theme="{{ $themePreference->current()->value }}" data-font-size="{{ $fontSizePreference->current()->value }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="description" content="{{ $type->lead() }}">
    <title>{{ $title }} — {{ config('app.name') }}</title>
    @packageAssets('polygon', \Simplysmart\Polygon\Theme\ThemeAssets::DOCUMENT)
</head>
<body class="pg-body pg-legal-page">
    <a class="pg-skip-link" href="#pg-legal-content">{{ text('polygon::legal.page.skip') }}</a>
    <header class="pg-top-app-bar pg-legal__bar">
        <a class="pg-legal__brand pg-title-large" href="{{ url('/') }}">{{ config('app.name') }}</a>
    </header>
    <main class="pg-legal" id="pg-legal-content" tabindex="-1">
        <header class="pg-legal__header">
            <span class="pg-legal__icon"><x-polygon::icon :name="$type->icon()" /></span>
            <div>
                <h1 class="pg-headline-large pg-legal__title">{{ $title }}</h1>
                <p class="pg-legal__eyebrow pg-body-medium">{{ text('polygon::legal.page.version', ['version' => $document->version, 'date' => $document->published_at ? local_date($document->published_at) : '—']) }}</p>
            </div>
        </header>
        @unless ($isCurrent)
            <div class="pg-alert pg-alert--warning pg-legal__notice" role="note"><x-polygon::icon name="alert" /><p>{{ text('polygon::legal.page.archived') }} <a href="{{ route('polygon.legal.show', ['document' => $type->value]) }}">{{ text('polygon::legal.page.current_link') }}</a></p></div>
        @endunless
        <p class="pg-legal__lead pg-body-large">{{ $type->lead() }}</p>
        <div class="pg-legal__columns">
            @if ($toc !== [])
                <nav class="pg-legal__toc" aria-labelledby="pg-legal-toc">
                    <h2 class="pg-title-small" id="pg-legal-toc">{{ text('polygon::legal.page.toc') }}</h2>
                    <ul>
                        @foreach ($toc as $entry)
                            <li><a href="#{{ $entry['id'] }}">{{ $entry['label'] }}</a></li>
                        @endforeach
                    </ul>
                </nav>
            @endif
            <article class="pg-legal__content">
                {!! $html !!}
            </article>
        </div>
        @if (count($versions) > 1)
            <section class="pg-legal__section" aria-labelledby="pg-legal-versions">
                <h2 class="pg-title-large" id="pg-legal-versions">{{ text('polygon::legal.page.versions') }}</h2>
                <ul class="pg-legal__versions">
                    @foreach ($versions as $entry)
                        <li>
                            @if ($entry->is($document))
                                <span aria-current="page">{{ text('polygon::legal.page.version', ['version' => $entry->version, 'date' => $entry->published_at ? local_date($entry->published_at) : '—']) }}</span>
                            @else
                                <a href="{{ route('polygon.legal.show', ['document' => $type->value, 'version' => $entry->version]) }}">{{ text('polygon::legal.page.version', ['version' => $entry->version, 'date' => $entry->published_at ? local_date($entry->published_at) : '—']) }}</a>
                            @endif
                        </li>
                    @endforeach
                </ul>
            </section>
        @endif
        @if ($related !== [])
            <section class="pg-legal__section" aria-labelledby="pg-legal-related">
                <h2 class="pg-title-large" id="pg-legal-related">{{ text('polygon::legal.page.related') }}</h2>
                <ul class="pg-legal__related">
                    @foreach ($related as $other)
                        <li>
                            <a class="pg-card pg-card--outlined pg-legal__related-card" href="{{ route('polygon.legal.show', ['document' => $other->value]) }}">
                                <span class="pg-legal__icon pg-legal__icon--small"><x-polygon::icon :name="$other->icon()" /></span>
                                <span class="pg-legal__related-body"><span class="pg-title-medium">{{ $other->label() }}</span><span class="pg-body-medium">{{ $other->lead() }}</span></span>
                                <x-polygon::icon name="chevron-right" />
                            </a>
                        </li>
                    @endforeach
                </ul>
            </section>
        @endif
    </main>
</body>
</html>
