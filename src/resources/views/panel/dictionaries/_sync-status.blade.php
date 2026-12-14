{{-- Stan ostatniej synchronizacji słownika wspólnego silnika (DictionarySync\DictionarySyncState z
Queries\DictionarySyncs\LatestDictionarySync — globalnie: panel, harmonogram, strefy, prośby) i „Synchronizuj teraz”
($action — adres POST; bez niego bez przycisku; przycisk wyłączony, gdy przebieg trwa). $sync: ?DictionarySyncState,
$action: ?string. --}}
<section class="pg-card pg-card--filled" aria-labelledby="dictionary-sync-title">
    <h2 class="pg-card__title" id="dictionary-sync-title">{{ text('polygon::dictionary_sync.status.title') }}</h2>
    @if ($sync === null)
        <p class="pg-card__text">{{ text('polygon::dictionary_sync.status.never') }}</p>
    @else
        <p class="pg-card__text">
            <span class="pg-badge pg-badge--{{ $sync->status->tone() }}">{{ $sync->status->label() }}</span>
            {{ $sync->summary() }}
        </p>
        <p class="pg-card__text pg-panel__muted">
            {{ text('polygon::dictionary_sync.status.initiator') }}: {{ $sync->initiator }}
            @if ($sync->startedAt !== null) · {{ text('polygon::dictionary_sync.status.started_at') }}: {{ local_date($sync->startedAt, 'D MMMM YYYY, HH:mm') }}@endif
            @if ($sync->durationMs !== null) · {{ text('polygon::dictionary_sync.status.duration') }}: {{ text('polygon::dictionary_sync.status.duration_value', ['seconds' => local_number(round($sync->durationMs / 1000, 1))]) }}@endif
        </p>
    @endif
    @if (($action ?? null) !== null)
        <form class="pg-card__footer" method="POST" action="{{ $action }}">
            @csrf
            <button class="pg-button" type="submit" @disabled($sync?->isRunning() ?? false)>{{ text('polygon::dictionary_sync.status.sync_now') }}</button>
        </form>
    @endif
</section>
