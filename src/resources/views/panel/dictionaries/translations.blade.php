{{-- Tłumaczenia (Http\Controllers\Panel\Dictionaries\TranslationController): pobranie szablonu każdego włączonego języka z postępem
uzupełnienia, eksport wszystkich języków, pusty szablon nowego języka i — z $canManage — przesłanie plików JSON.
$translationLanguages: list<array{language: Language, counts: array{translated: int, all: int, percent: float}}>, $source: string. --}}
<p class="pg-panel__lead">{{ text('polygon::panel.dictionaries.translations.lead', ['source' => $source]) }}</p>

<section class="pg-panel__section pg-card pg-card--outlined" aria-labelledby="translations-download">
    <h2 class="pg-card__title" id="translations-download">{{ text('polygon::panel.dictionaries.translations.download_title') }}</h2>
    @if ($translationLanguages === [])
        <p class="pg-card__text">{{ text('polygon::panel.dictionaries.translations.empty') }}</p>
    @else
        <div class="pg-table-wrap" tabindex="0" role="region" aria-labelledby="translations-download">
            <table class="pg-table">
                <thead>
                    <tr>
                        <th scope="col">{{ text('polygon::panel.dictionaries.translations.language') }}</th>
                        <th scope="col">{{ text('polygon::panel.dictionaries.code') }}</th>
                        <th scope="col">{{ text('polygon::panel.dictionaries.translations.progress') }}</th>
                        <th scope="col"><span class="pg-visually-hidden">{{ text('polygon::panel.dictionaries.translations.download') }}</span></th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($translationLanguages as $row)
                        <tr>
                            <th scope="row">{{ $row['language']->name }}</th>
                            <td>{{ $row['language']->code }}</td>
                            <td>
                                <progress class="pg-progress pg-panel__progress" max="100" value="{{ $row['counts']['percent'] }}" aria-hidden="true"></progress>
                                {{ text('polygon::panel.dictionaries.translations.progress_value', ['translated' => local_number($row['counts']['translated']), 'all' => local_number($row['counts']['all']), 'percent' => local_number($row['counts']['percent'], 1)]) }}
                            </td>
                            <td class="pg-panel__actions-cell">
                                <a class="pg-button pg-button--text" href="{{ route('polygon.dictionaries.translations.download', ['language' => $row['language']->code]) }}" download><x-polygon::icon name="download" />{{ text('polygon::panel.dictionaries.translations.download') }}<span class="pg-visually-hidden">: {{ $row['language']->name }}</span></a>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
    <p class="pg-panel__button-row">
        @if ($translationLanguages !== [])
            <a class="pg-button pg-button--tonal" href="{{ route('polygon.dictionaries.translations.export') }}" download><x-polygon::icon name="download" />{{ text('polygon::panel.dictionaries.translations.export') }}</a>
        @endif
        <a class="pg-button pg-button--outlined" href="{{ route('polygon.dictionaries.translations.template') }}" download aria-describedby="translations-template-hint"><x-polygon::icon name="download" />{{ text('polygon::panel.dictionaries.translations.template') }}</a>
    </p>
    <p class="pg-panel__muted pg-body-small" id="translations-template-hint">{{ text('polygon::panel.dictionaries.translations.template_hint') }}</p>
</section>

@if ($canManage)
    <section class="pg-panel__section pg-card pg-card--outlined" aria-labelledby="translations-upload">
        <h2 class="pg-card__title" id="translations-upload">{{ text('polygon::panel.dictionaries.translations.upload_title') }}</h2>
        <form method="POST" action="{{ route('polygon.dictionaries.translations.import') }}" enctype="multipart/form-data">
            @csrf
            <label class="pg-panel__file">
                <span>{{ text('polygon::panel.dictionaries.translations.files') }}</span>
                <input type="file" name="files[]" accept=".json,application/json" multiple required aria-describedby="translations-files-hint" @if ($errors->has('files') || $errors->has('files.*')) aria-invalid="true" @endif>
            </label>
            <p class="pg-panel__muted pg-body-small" id="translations-files-hint">{{ text('polygon::panel.dictionaries.translations.files_hint', ['count' => \Simplysmart\Polygon\Translation\TranslationImport::MAX_FILES, 'size' => local_number(\Simplysmart\Polygon\Translation\TranslationImport::MAX_KILOBYTES)]) }}</p>
            <p class="pg-panel__button-row">
                <button class="pg-button pg-button--tonal" type="submit"><x-polygon::icon name="upload" />{{ text('polygon::panel.dictionaries.translations.upload') }}</button>
            </p>
        </form>
    </section>
@endif
