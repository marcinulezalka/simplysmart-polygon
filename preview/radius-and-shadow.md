# Kształty i elevation

- [Kształty](#shape)
- [Elevation](#elevation)
- [Stany](#states)
- [Tokeny](#tokens)

Zaokrąglenia ze skali kształtów M3 (`--md-sys-shape-corner-*`), uniesienie z poziomów elevation (`--md-sys-elevation-level1`–`3`). W trybach WCAG cieni nie ma — krawędź rysuje `--md-sys-elevation-edge`.

<a name="shape"></a>
## Kształty

`extra-small` — pola i menu, `small` — chipy, `medium` — karty, `large` — szuflady i FAB, `extra-large` — okna dialogowe, `full` — przyciski.

```blade preview
<div class="pg-demo">
    @foreach (['extra-small', 'small', 'medium', 'large', 'extra-large', 'full'] as $corner)
        <div class="pg-demo__box pg-demo__box--{{ $corner }}">{{ $corner }}</div>
    @endforeach
</div>
```

<a name="elevation"></a>
## Elevation

`level1` — karty i przyciski uniesione, `level2` — menu i panel akcji, `level3` — okna dialogowe, snackbar i FAB.

```blade preview
<div class="pg-demo">
    @foreach ([1, 2, 3] as $level)
        <div class="pg-demo__box pg-demo__box--medium pg-demo__box--level{{ $level }}">level{{ $level }}</div>
    @endforeach
</div>
```

<a name="states"></a>
## Stany

Najechanie, fokus i wciśnięcie kładą na komponencie warstwę stanu w kolorze jego treści (8%, 10%, 10%); kontrolka nieaktywna ma 12% tła i 38% treści. Kształt i położenie się nie zmieniają.

<a name="tokens"></a>
## Tokeny

```blade preview
@inject('tokens', \Simplysmart\Polygon\Theme\ThemeTokens::class)
<div class="pg-demo__scroll" tabindex="0" role="region" aria-label="Tokeny kształtów, stanów i ruchu">
    <table class="pg-table">
        <thead><tr><th>Token</th><th>Wartość</th></tr></thead>
        <tbody>
            @foreach ($tokens->base() as $token => $value)
                @continue(str_contains($token, 'typeface') || str_contains($token, 'typescale'))
                <tr><td class="pg-demo__mono">{{ $token }}</td><td class="pg-demo__mono">{{ $value }}</td></tr>
            @endforeach
        </tbody>
    </table>
</div>
```
