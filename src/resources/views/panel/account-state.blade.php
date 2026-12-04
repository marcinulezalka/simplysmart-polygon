{{-- Stan konta strefy jako odznaka: wyłączone, zablokowane po błędnych PIN-ach, bez PIN-u albo aktywne. $account: Models\ZoneAccount. --}}
@if (! $account->is_active)
    <span class="pg-badge pg-badge--danger">{{ text('polygon::panel.zones.state.inactive') }}</span>
@elseif ($account->isLocked())
    <span class="pg-badge pg-badge--warning">{{ text('polygon::panel.zones.state.locked') }}</span>
@elseif (! $account->hasPin())
    <span class="pg-badge pg-badge--info">{{ text('polygon::panel.zones.state.no_pin') }}</span>
@else
    <span class="pg-badge pg-badge--success">{{ text('polygon::panel.zones.state.active') }}</span>
@endif
