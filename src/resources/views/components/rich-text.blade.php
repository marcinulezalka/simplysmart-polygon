{{-- Edytor treści sformatowanej (WYSIWYG) — komponent bazowy dla każdej strefy (docs/assety.md → „Edytor treści”):
pasek formatowania (nagłówek, podtytuł, pogrubienie, kursywa, listy, cytat, odnośnik, cofnij i ponów) i pole edycji
z treścią jako HTML (View\RichText). Treść wraca do formularza jako Markdown w polu `$name` — zachowanie w
resources/js/rich-text.js. Bez JS zostaje zwykłe pole tekstowe z Markdown; pole wyłączone (np. w `<fieldset disabled>`)
daje podgląd bez paska. Props: $id, $name, $label, $value (Markdown), $hint; atrybuty przechodzą na kontener. --}}
@props(['id', 'name', 'label', 'value' => '', 'hint' => null])
@php
    $buttons = [
        ['block' => 'p', 'text' => '¶', 'label' => 'paragraph'],
        ['block' => 'h2', 'text' => 'H2', 'label' => 'heading_2'],
        ['block' => 'h3', 'text' => 'H3', 'label' => 'heading_3'],
        null,
        ['command' => 'bold', 'icon' => 'bold', 'label' => 'bold'],
        ['command' => 'italic', 'icon' => 'italic', 'label' => 'italic'],
        null,
        ['command' => 'insertUnorderedList', 'icon' => 'list-bulleted', 'label' => 'bullet_list'],
        ['command' => 'insertOrderedList', 'icon' => 'list-numbered', 'label' => 'numbered_list'],
        ['block' => 'blockquote', 'icon' => 'quote', 'label' => 'quote'],
        null,
        ['action' => 'link', 'icon' => 'link', 'label' => 'link'],
        ['command' => 'unlink', 'icon' => 'link-off', 'label' => 'unlink'],
        null,
        ['command' => 'undo', 'icon' => 'undo', 'label' => 'undo'],
        ['command' => 'redo', 'icon' => 'redo', 'label' => 'redo'],
    ];
@endphp
<div {{ $attributes->class(['pg-rich-text']) }} data-pg-rich-text data-link-prompt="{{ text('polygon::rich_text.link_prompt') }}" data-link-invalid="{{ text('polygon::rich_text.link_invalid') }}">
    <label class="pg-rich-text__label" id="{{ $id }}-label" for="{{ $id }}">{{ $label }}</label>
    <div class="pg-rich-text__box">
        <div class="pg-rich-text__toolbar" role="toolbar" aria-label="{{ text('polygon::rich_text.toolbar') }}" aria-controls="{{ $id }}-editor" hidden>
            @foreach ($buttons as $button)
                @if ($button === null)
                    <span class="pg-rich-text__divider" aria-hidden="true"></span>
                @else
                    @php($toggle = isset($button['block']) || in_array($button['command'] ?? '', ['bold', 'italic', 'insertUnorderedList', 'insertOrderedList'], true))
                    <button class="pg-icon-button pg-rich-text__button" type="button" tabindex="-1"
                        aria-label="{{ text('polygon::rich_text.' . $button['label']) }}" title="{{ text('polygon::rich_text.' . $button['label']) }}"
                        @if ($toggle) aria-pressed="false" @endif
                        @isset($button['block']) data-block="{{ $button['block'] }}" @endisset
                        @isset($button['command']) data-command="{{ $button['command'] }}" @endisset
                        @isset($button['action']) data-action="{{ $button['action'] }}" @endisset>
                        @isset($button['icon'])<x-polygon::icon :name="$button['icon']" />@else<span aria-hidden="true">{{ $button['text'] }}</span>@endisset
                    </button>
                @endif
            @endforeach
        </div>
        <div class="pg-rich-text__editor" id="{{ $id }}-editor" hidden>{!! \Simplysmart\Polygon\View\RichText::html($value) !!}</div>
        <textarea class="pg-rich-text__source" id="{{ $id }}" name="{{ $name }}" rows="14" @if ($hint) aria-describedby="{{ $id }}-hint" @endif>{{ $value }}</textarea>
    </div>
    @if ($hint)
        <p class="pg-rich-text__hint" id="{{ $id }}-hint">{{ $hint }}</p>
    @endif
</div>
