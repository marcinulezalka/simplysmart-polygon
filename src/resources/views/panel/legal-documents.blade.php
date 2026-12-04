{{-- Sekcja „Dokumenty prawne” (Http\Controllers\Panel\LegalDocumentController): zakładki dokumentów, formularz szkicu (tytuł i treść
Markdown w każdym języku interfejsu; bez `settings.manage` tylko do odczytu), publikacja szkicu i lista opublikowanych wersji.
$document: Enums\LegalDocumentType, $content: ?Models\LegalDocument (szkic albo bieżąca wersja), $isDraft, $versions, $locales,
$defaultLocale, $canManage. --}}
@extends('polygon::layouts.panel')

@section('title', text('polygon::panel.sections.legal_documents.label'))

@section('content')
    <nav class="pg-panel__tabs pg-tabs" aria-label="{{ text('polygon::panel.legal.tabs') }}">
        @foreach (\Simplysmart\Polygon\Enums\LegalDocumentType::cases() as $type)
            <a class="pg-tabs__tab" href="{{ route('polygon.legal-documents.index', ['document' => $type->value]) }}" @if ($type === $document) aria-current="page" @endif><x-polygon::icon :name="$type->icon()" />{{ $type->label() }}</a>
        @endforeach
    </nav>
    <p class="pg-panel__lead pg-body-large">{{ $document->lead() }}</p>

    <form class="pg-panel__section pg-card pg-card--outlined" method="POST" action="{{ route('polygon.legal-documents.update', ['document' => $document->value]) }}">
        @csrf
        @method('PUT')
        <h2 class="pg-card__title">{{ $isDraft ? text('polygon::panel.legal.draft') : text('polygon::panel.legal.new_draft') }}</h2>
        <p class="pg-card__text">{{ text('polygon::panel.legal.markdown_hint', ['locale' => strtoupper($defaultLocale)]) }}</p>
        <fieldset class="pg-panel__fields" @disabled(! $canManage)>
            <legend class="pg-visually-hidden">{{ $document->label() }}</legend>
            @foreach ($locales as $locale)
                @php($text = $content?->content($locale) ?? ['title' => '', 'body' => ''])
                <div class="pg-text-field">
                    <input class="pg-text-field__input" id="title-{{ $locale }}" name="title[{{ $locale }}]" value="{{ old('title.' . $locale, $text['title']) }}" maxlength="255" placeholder=" ">
                    <label class="pg-text-field__label" for="title-{{ $locale }}">{{ text('polygon::panel.legal.field_title', ['locale' => strtoupper($locale)]) }}</label>
                </div>
                <div class="pg-text-field">
                    <textarea class="pg-text-field__input pg-panel__body" id="body-{{ $locale }}" name="body[{{ $locale }}]" rows="14" placeholder=" ">{{ old('body.' . $locale, $text['body']) }}</textarea>
                    <label class="pg-text-field__label" for="body-{{ $locale }}">{{ text('polygon::panel.legal.field_body', ['locale' => strtoupper($locale)]) }}</label>
                </div>
            @endforeach
        </fieldset>
        @if ($canManage)
            <div class="pg-card__footer">
                <button class="pg-button pg-button--tonal" type="submit"><x-polygon::icon name="save" />{{ text('polygon::panel.legal.save') }}</button>
            </div>
        @endif
    </form>

    @if ($canManage && $isDraft)
        <form class="pg-panel__section pg-card pg-card--filled" method="POST" action="{{ route('polygon.legal-documents.publish', ['document' => $document->value]) }}">
            @csrf
            <h2 class="pg-card__title">{{ text('polygon::panel.legal.publish_title') }}</h2>
            <p class="pg-card__text">{{ text('polygon::panel.legal.publish_lead') }}</p>
            <div class="pg-card__footer">
                <button class="pg-button" type="submit"><x-polygon::icon name="publish" />{{ text('polygon::panel.legal.publish') }}</button>
            </div>
        </form>
    @endif

    <section class="pg-panel__section" aria-labelledby="legal-versions">
        <h2 class="pg-title-large" id="legal-versions">{{ text('polygon::panel.legal.versions') }}</h2>
        <div class="pg-table-wrap" tabindex="0" role="region" aria-labelledby="legal-versions">
            <table class="pg-table">
                <thead>
                    <tr>
                        <th scope="col">{{ text('polygon::panel.legal.version') }}</th>
                        <th scope="col">{{ text('polygon::panel.legal.title') }}</th>
                        <th scope="col" class="pg-table__number">{{ text('polygon::panel.legal.published_at') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($versions as $version)
                        <tr>
                            <th scope="row">{{ $version->version }}@if ($loop->first) <span class="pg-badge pg-badge--success">{{ text('polygon::panel.legal.current') }}</span>@endif</th>
                            <td>{{ $version->content($defaultLocale)['title'] }}</td>
                            <td class="pg-table__number">{{ $version->published_at === null ? '—' : local_date($version->published_at) }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="3">{{ text('polygon::panel.legal.empty') }}</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>
@endsection
