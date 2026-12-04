{{-- Ikona konturowa 24 × 24 (View\IconPaths) w kolorze tekstu, ozdobna (`aria-hidden`) — nazwę czynności niesie etykieta
elementu. Props: $name; atrybuty przechodzą na <svg>. --}}
@props(['name'])
<svg {{ $attributes->class(['pg-icon']) }} viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" focusable="false" aria-hidden="true"><path d="{{ \Simplysmart\Polygon\View\IconPaths::for($name) }}" /></svg>
