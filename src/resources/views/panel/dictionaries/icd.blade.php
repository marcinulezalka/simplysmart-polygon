{{-- Słownik ICD-10: stan ostatniej synchronizacji (źródło API FHIR albo plik RSK3 — $sync->source) z „Synchronizuj
teraz” i „Sprawdź połączenie z API” ($canManage), wyszukiwarka (`q` — kod albo nazwa) i filtr stanu (`state`), tabela
stronicowana, import pliku CSV z odnośnikiem do wyszukiwarki ICD-10 Centrum e-Zdrowia (rsk3.ezdrowie.gov.pl — skąd
pobrać kody do pliku), oba ($canManage). $sync: ?DictionarySyncState, $codes: LengthAwarePaginator<IcdCode>,
$activeCount, $search, $state. --}}
@include('polygon::panel.dictionaries._sync-status', ['sync' => $sync, 'action' => $canManage ? route('polygon.dictionaries.icd.sync') : null])

@if ($sync?->source)
    <p class="pg-panel__muted pg-body-small">{{ text('polygon::icd10.sync_source_' . $sync->source) }}</p>
@endif

@if ($canManage)
    <form class="pg-panel__button-row" method="POST" action="{{ route('polygon.dictionaries.icd.check-connection') }}">
        @csrf
        <button class="pg-button pg-button--outlined" type="submit">{{ text('polygon::icd10.check_connection') }}</button>
    </form>
@endif

<form class="pg-panel__filters" method="GET" role="search">
    <div class="pg-text-field">
        <input class="pg-text-field__input" id="icd-search" type="search" name="q" value="{{ $search }}" maxlength="100" placeholder=" ">
        <label class="pg-text-field__label" for="icd-search">{{ text('polygon::icd10.search') }}</label>
    </div>
    <div class="pg-text-field pg-panel__filter-field">
        <select class="pg-text-field__input" id="icd-state" name="state">
            <option value="">{{ text('polygon::panel.dictionaries.all') }}</option>
            <option value="{{ \Simplysmart\Polygon\Queries\Dictionaries\IcdCodeList::ACTIVE }}" @selected($state === \Simplysmart\Polygon\Queries\Dictionaries\IcdCodeList::ACTIVE)>{{ text('polygon::icd10.active') }}</option>
            <option value="{{ \Simplysmart\Polygon\Queries\Dictionaries\IcdCodeList::WITHDRAWN }}" @selected($state === \Simplysmart\Polygon\Queries\Dictionaries\IcdCodeList::WITHDRAWN)>{{ text('polygon::icd10.withdrawn') }}</option>
        </select>
        <label class="pg-text-field__label" for="icd-state">{{ text('polygon::panel.dictionaries.state') }}</label>
    </div>
    <button class="pg-button pg-button--tonal" type="submit">{{ text('polygon::panel.dictionaries.search_action') }}</button>
</form>
<p class="pg-panel__count pg-body-medium" role="status">{{ text('polygon::icd10.count', ['count' => local_number($codes->total()), 'active' => local_number($activeCount)]) }}</p>

<div class="pg-table-wrap" tabindex="0" role="region" aria-label="{{ text('polygon::panel.dictionaries.tabs.icd') }}">
    <table class="pg-table">
        <thead>
            <tr>
                <th scope="col">{{ text('polygon::icd10.code') }}</th>
                <th scope="col">{{ text('polygon::icd10.name') }}</th>
                <th scope="col">{{ text('polygon::icd10.parent') }}</th>
                <th scope="col">{{ text('polygon::panel.dictionaries.state') }}</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($codes as $code)
                <tr>
                    <th scope="row"><code>{{ $code->code }}</code></th>
                    <td>{{ $code->name }}</td>
                    <td>{{ $code->parent_code }}</td>
                    <td><span @class(['pg-badge', 'pg-badge--success' => $code->is_active])>{{ $code->is_active ? text('polygon::icd10.active') : text('polygon::icd10.withdrawn') }}</span></td>
                </tr>
            @empty
                <tr><td colspan="4">{{ text('polygon::icd10.empty') }}</td></tr>
            @endforelse
        </tbody>
    </table>
</div>
@include('polygon::panel.pager', ['paginator' => $codes])

@if ($canManage)
    <section class="pg-panel__section pg-card pg-card--outlined" aria-labelledby="icd-upload">
        <h2 class="pg-card__title" id="icd-upload">{{ text('polygon::icd10.import_title') }}</h2>
        <p class="pg-panel__muted pg-body-small">{{ text('polygon::icd10.search_gov_hint') }}</p>
        <p class="pg-panel__button-row">
            <a class="pg-button pg-button--outlined" href="https://rsk3.ezdrowie.gov.pl/" target="_blank" rel="noopener noreferrer"><x-polygon::icon name="search" />{{ text('polygon::icd10.search_gov') }}<span class="pg-visually-hidden"> {{ text('polygon::icd10.external_window') }}</span></a>
        </p>
        <form method="POST" action="{{ route('polygon.dictionaries.icd.import') }}" enctype="multipart/form-data">
            @csrf
            <label class="pg-panel__file">
                <span>{{ text('polygon::icd10.import_file') }}</span>
                <input type="file" name="file" accept=".zip,application/zip,.xml,application/xml,text/xml,.csv,text/csv,text/plain" required aria-describedby="icd-import-hint" @if ($errors->has('file')) aria-invalid="true" @endif>
            </label>
            <p class="pg-panel__muted pg-body-small" id="icd-import-hint">{{ text('polygon::icd10.import_hint') }}</p>
            <p class="pg-panel__button-row">
                <button class="pg-button pg-button--tonal" type="submit"><x-polygon::icon name="upload" />{{ text('polygon::icd10.import') }}</button>
            </p>
        </form>
    </section>
@endif
