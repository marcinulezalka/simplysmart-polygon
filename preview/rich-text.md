# Edytor treści

- [Edytor z paskiem formatowania](#editor)
- [Tylko do odczytu](#readonly)

Edytor WYSIWYG `<x-polygon::rich-text>` do dłuższych treści sformatowanych (dokumenty prawne, opisy). Treść jest
zapisywana jako Markdown, a wyświetlana jako HTML przez `View\RichText::html()` (surowy HTML z treści jest zamieniany
na tekst, niebezpieczne odnośniki pomijane). Opis: [Edytor treści](../docs/assety.md#edytor-treści).

<a name="editor"></a>
## Edytor z paskiem formatowania

Pasek M3 z przełącznikami (stan `aria-pressed`, także tłem wskaźnika): zwykły tekst, nagłówek, podtytuł, pogrubienie,
kursywa, listy, cytat, odnośnik (Ctrl+K), cofnij i ponów. Pasek ma jeden przystanek Tab, między przyciskami prowadzą
strzałki, Home i End. Wklejony tekst traci style i znaczniki spoza tego zestawu. Bez JS zostaje pole z Markdown.

```blade preview
<form onsubmit="return false">
    <x-polygon::rich-text id="preview-body" name="body" label="Treść" :value="'## Cel przetwarzania' . PHP_EOL . PHP_EOL . 'Dane przetwarzamy, aby **świadczyć usługę** i *rozliczać* płatności.' . PHP_EOL . PHP_EOL . '- dane konta' . PHP_EOL . '- dane rozliczeniowe'" hint="Publikacja wymaga tytułu i treści." />
</form>
```

<a name="readonly"></a>
## Tylko do odczytu

Pole wyłączone (np. w `<fieldset disabled>` bez uprawnienia do zmian) pokazuje sformatowaną treść bez paska.

```blade preview
<fieldset disabled style="margin:0;padding:0;border:0">
    <x-polygon::rich-text id="preview-readonly" name="readonly" label="Treść" value="Treść widoczna **bez możliwości zmiany**." />
</fieldset>
```
