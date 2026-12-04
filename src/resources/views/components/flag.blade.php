{{-- Flaga kraju albo języka (kod `flag_icon`, View\FlagIcons, trasa polygon.flags.show) jako obrazek 4:3 ładowany
leniwie; bez kodu nic. Domyślnie dekoracyjna (alt pusty) — nazwa stoi obok; `label` daje opis dla czytników. --}}
@props(['code' => null, 'label' => '', 'size' => 20])
@if (is_string($code) && $code !== '')
    <img {{ $attributes->class('pg-flag') }} src="{{ route('polygon.flags.show', ['flag' => $code]) }}" alt="{{ $label }}" width="{{ $size }}" height="{{ (int) round($size * 3 / 4) }}" loading="lazy" decoding="async">
@endif
