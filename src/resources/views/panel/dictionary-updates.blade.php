{{-- Sekcja „Prośby o aktualizację” (Http\Controllers\Panel\DictionaryUpdateController): ostatnie prośby stref o aktualizację
słowników (czekające na górze) ze stanem, kto prosi i wynikiem; zatwierdzenie albo odrzucenie czekającej (`dictionaries.manage`).
$requests: Collection<Models\DictionaryUpdateRequest>, $canManage. --}}
@extends('polygon::layouts.panel')

@section('title', text('polygon::panel.sections.dictionary_updates.label'))

@section('content')
    <p class="pg-panel__lead pg-body-large">{{ text('polygon::panel.dictionary_updates.lead') }}</p>
    @if ($requests->isEmpty())
        <p class="pg-panel__empty pg-body-large">{{ text('polygon::panel.dictionary_updates.empty') }}</p>
    @else
        <div class="pg-table-wrap" tabindex="0" role="region" aria-label="{{ text('polygon::panel.sections.dictionary_updates.label') }}">
            <table class="pg-table">
                <thead>
                    <tr>
                        <th scope="col">{{ text('polygon::panel.dictionary_updates.dictionary') }}</th>
                        <th scope="col">{{ text('polygon::panel.dictionary_updates.zone') }}</th>
                        <th scope="col">{{ text('polygon::panel.dictionary_updates.requested_at') }}</th>
                        <th scope="col">{{ text('polygon::panel.dictionary_updates.status') }}</th>
                        <th scope="col">{{ text('polygon::panel.dictionary_updates.result') }}</th>
                        @if ($canManage)<th scope="col"><span class="pg-visually-hidden">{{ text('polygon::panel.dictionary_updates.actions') }}</span></th>@endif
                    </tr>
                </thead>
                <tbody>
                    @foreach ($requests as $request)
                        <tr>
                            <th scope="row">{{ $request->name }}</th>
                            <td>{{ $request->zone }}</td>
                            <td>{{ $request->created_at === null ? '—' : local_date($request->created_at, 'L LT') }}</td>
                            <td><span @class(['pg-badge', 'pg-badge--' . $request->status->tone() => $request->status->tone() !== null])>{{ $request->status->label() }}</span></td>
                            <td>{{ $request->result ?? '—' }}</td>
                            @if ($canManage)
                                <td class="pg-panel__actions-cell">
                                    @if ($request->status === \Simplysmart\Polygon\Enums\DictionaryUpdateStatus::Pending)
                                        <form method="POST" action="{{ route('polygon.dictionary-updates.approve', ['dictionaryRequest' => $request->token]) }}">
                                            @csrf
                                            <button class="pg-button pg-button--tonal" type="submit"><x-polygon::icon name="check" />{{ text('polygon::panel.dictionary_updates.approve') }}<span class="pg-visually-hidden">: {{ $request->name }}</span></button>
                                        </form>
                                        <form method="POST" action="{{ route('polygon.dictionary-updates.reject', ['dictionaryRequest' => $request->token]) }}">
                                            @csrf
                                            <button class="pg-button pg-button--text" type="submit">{{ text('polygon::panel.dictionary_updates.reject') }}<span class="pg-visually-hidden">: {{ $request->name }}</span></button>
                                        </form>
                                    @endif
                                </td>
                            @endif
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
@endsection
