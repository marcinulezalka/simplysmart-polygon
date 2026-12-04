# Kolory

- [Role kolorów](#roles)
- [Powierzchnie](#surfaces)
- [Kolory znaczeniowe](#meaning)
- [Wartości tokenów](#tokens)
- [Tryby kolorystyczne](#modes)
- [Kontrast](#contrast)

Kolory to role Material Design 3 w tokenach `--md-sys-color-*`. Każda rola ma parę `on-*` — kolor treści, który na niej stoi. Każdy token ma wartość w każdym trybie, więc komponent nie ma własnych reguł trybu. Zmień tryb w nagłówku strony, a przykłady przełączą się razem z nią.

<a name="roles"></a>
## Role kolorów

`primary` to główne akcje i bieżący stan, `secondary` — elementy mniej wyróżnione (zaznaczenie w nawigacji, przyciski tonalne), `tertiary` — akcenty kontrastujące, `error` — błędy i usuwanie. Kontener (`*-container`) to spokojniejsze tło tej samej roli.

```blade preview
<div class="pg-demo">
    @foreach (['primary', 'primary-container', 'secondary', 'secondary-container', 'tertiary', 'tertiary-container', 'error', 'error-container', 'inverse-surface'] as $role)
        <div class="pg-demo__swatch pg-demo__swatch--{{ $role }}"><span class="pg-demo__label">{{ $role }}</span></div>
    @endforeach
</div>
```

<a name="surfaces"></a>
## Powierzchnie

Tło strony to `surface`; kontenery od `lowest` do `highest` budują warstwy (karty, paski, menu, okna dialogowe) bez cieni, które w trybach WCAG znikają.

```blade preview
<div class="pg-demo">
    @foreach (['surface-dim', 'surface', 'surface-bright', 'surface-container-lowest', 'surface-container-low', 'surface-container', 'surface-container-high', 'surface-container-highest'] as $surface)
        <div class="pg-demo__swatch pg-demo__swatch--{{ $surface }}"><span class="pg-demo__label">{{ $surface }}</span></div>
    @endforeach
</div>
```

<a name="meaning"></a>
## Kolory znaczeniowe

Kolory własne M3 (`success`, `warning`, `info`) zharmonizowane z kolorem marki, każdy z kontenerem i parami `on-*`. Znaczenie zawsze także w tekście albo ikonie, nie samym kolorem (WCAG 1.4.1).

```blade preview
<div class="pg-demo">
    @foreach (['success', 'success-container', 'warning', 'warning-container', 'info', 'info-container'] as $role)
        <div class="pg-demo__swatch pg-demo__swatch--{{ $role }}"><span class="pg-demo__label">{{ $role }}</span></div>
    @endforeach
</div>
```

<a name="tokens"></a>
## Wartości tokenów

`--md-sys-color-focus-ring` to rozszerzenie M3: kolor obrysu fokusu.

```blade preview
@inject('tokens', \Simplysmart\Polygon\Theme\ThemeTokens::class)
<div class="pg-demo__scroll" tabindex="0" role="region" aria-label="Wartości tokenów kolorów">
    <table class="pg-table">
        <thead><tr><th>Token</th><th>Teraz</th>@foreach ($tokens->modes() as $mode)<th>{{ $mode->label() }}</th>@endforeach</tr></thead>
        <tbody>
            @foreach ($tokens->of(\Simplysmart\Polygon\Enums\ColorTheme::Light) as $token => $value)
                @continue(! str_starts_with($token, '--md-sys-color-'))
                <tr>
                    <td class="pg-demo__mono">{{ $token }}</td>
                    <td><span class="pg-demo__token" style="background: var({{ $token }})"></span></td>
                    @foreach ($tokens->modes() as $mode)<td class="pg-demo__mono">{{ $tokens->of($mode)[$token] }}</td>@endforeach
                </tr>
            @endforeach
        </tbody>
    </table>
</div>
```

<a name="modes"></a>
## Tryby kolorystyczne

Mechanizm: [Tryby kolorystyczne](../docs/assety.md#tryby-kolorystyczne). Paleta: [Motyw Material Design](../docs/assety.md#motyw-material-design).

| Tryb | Schemat M3 |
| --- | --- |
| `auto` | według systemu: jasny, ciemny albo duży kontrast |
| `light` | jasny, kontrast standardowy |
| `dark` | ciemny, kontrast standardowy |
| `wcag` | jasny, kontrast średni, bez cieni |
| `wcag-contrast` | ciemny, kontrast wysoki, bez cieni |

<a name="contrast"></a>
## Kontrast

Wymagania WCAG 2.2 obowiązują w każdym trybie; pilnuje ich test motywu (`tests/Theme/ThemeTokensTest`) dla każdej pary rola i tło.

| Element | jasny, ciemny, `wcag` | `wcag-contrast` |
| --- | --- | --- |
| Tekst i ikony na powierzchniach, pary `on-*` | 4.5:1 | 7:1 |
| Obrys kontrolek (`outline`) i obrys fokusu | 3:1 | 3:1 |
| Linie (`outline-variant`) | — | 3:1 (także `wcag`) |
