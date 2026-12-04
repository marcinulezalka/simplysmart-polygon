{{-- Wpisy słownika krajów, języków albo walut: wyszukiwarka (`q`) i tabela z flagą (kraje i języki), kodem, stanem i przełącznikiem włączenia.
$dictionary: Localization\Dictionary, $entries, $codeColumn, $search, $canManage. --}}
<form class="pg-panel__filters" method="GET" role="search">
    <div class="pg-text-field">
        <input class="pg-text-field__input" id="dictionary-search" type="search" name="q" value="{{ $search }}" placeholder=" ">
        <label class="pg-text-field__label" for="dictionary-search">{{ text('polygon::panel.dictionaries.search') }}</label>
    </div>
    <button class="pg-button pg-button--tonal" type="submit">{{ text('polygon::panel.dictionaries.search_action') }}</button>
</form>
<p class="pg-panel__count pg-body-medium" role="status">{{ text('polygon::panel.dictionaries.count', ['count' => local_number($entries->count())]) }}</p>
<div class="pg-table-wrap" tabindex="0" role="region" aria-label="{{ text('polygon::panel.dictionaries.tabs.' . $dictionary->value) }}">
    <table class="pg-table">
        <thead>
            <tr>
                <th scope="col">{{ text('polygon::panel.dictionaries.name') }}</th>
                <th scope="col">{{ text('polygon::panel.dictionaries.code') }}</th>
                <th scope="col">{{ text('polygon::panel.dictionaries.state') }}</th>
                @if ($canManage)<th scope="col"><span class="pg-visually-hidden">{{ text('polygon::panel.dictionary_updates.actions') }}</span></th>@endif
            </tr>
        </thead>
        <tbody>
            @foreach ($entries as $entry)
                <tr>
                    <th scope="row">@if (! $entry instanceof \Simplysmart\Polygon\Models\Dictionaries\Currency)<x-polygon::flag :code="$entry->flag_icon" />@endif{{ $entry->name }}@if ($entry->is_default) <span class="pg-badge pg-badge--info">{{ text('polygon::panel.dictionaries.default') }}</span>@endif</th>
                    <td><code>{{ $entry->getAttribute($codeColumn) }}</code></td>
                    <td><span @class(['pg-badge', 'pg-badge--success' => $entry->is_active])>{{ $entry->is_active ? text('polygon::panel.dictionaries.active') : text('polygon::panel.dictionaries.inactive') }}</span></td>
                    @if ($canManage)
                        <td class="pg-panel__actions-cell">
                            <form method="POST" action="{{ route('polygon.dictionaries.toggle', ['dictionary' => $dictionary->value, 'code' => $entry->getAttribute($codeColumn)]) }}">
                                @csrf
                                <button class="pg-button pg-button--text" type="submit">{{ $entry->is_active ? text('polygon::panel.dictionaries.disable') : text('polygon::panel.dictionaries.enable') }}<span class="pg-visually-hidden">: {{ $entry->name }}</span></button>
                            </form>
                        </td>
                    @endif
                </tr>
            @endforeach
        </tbody>
    </table>
</div>
