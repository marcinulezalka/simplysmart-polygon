# Typografia

- [Krój](#families)
- [Skala](#scale)
- [Rozmiar tekstu](#sizes)
- [Tokeny](#tokens)

Krój Roboto Flex (licencja OFL) jest hostowany w paczce (`resources/fonts/roboto-flex`, zestawy latin i latin-ext, oś grubości), bez ładowania z Google. Skala to 15 stylów M3 w tokenach `--md-sys-typescale-*` (skrót `font`) i klasach `.pg-<styl>`.

<a name="families"></a>
## Krój

```blade preview
<p class="pg-body-large">Roboto Flex: zażółć gęślą jaźń 0123456789</p>
<p class="pg-demo__mono">Kod: zażółć gęślą jaźń 0123456789</p>
```

<a name="scale"></a>
## Skala

`display` — duże liczby i hasła, `headline` — nagłówki stron, `title` — nagłówki kart i sekcji, `body` — tekst, `label` — przyciski, zakładki i etykiety.

```blade preview
<div class="pg-demo pg-demo--column">
    @foreach (['display-large', 'display-medium', 'display-small', 'headline-large', 'headline-medium', 'headline-small', 'title-large', 'title-medium', 'title-small', 'body-large', 'body-medium', 'body-small', 'label-large', 'label-medium', 'label-small'] as $style)
        <p class="pg-{{ $style }}" style="margin: 0">{{ $style }}</p>
    @endforeach
</div>
```

<a name="sizes"></a>
## Rozmiar tekstu

Trzy rozmiary: `a`, `aa` i `aaa`. Skalują wszystkie wymiary w `rem` (WCAG 1.4.4). Mechanizm: [Rozmiar czcionki](../docs/assety.md#rozmiar-czcionki).

```blade preview
<p class="pg-body-large">Zmień rozmiar tekstu w nagłówku strony.</p>
```

<a name="tokens"></a>
## Tokeny

```blade preview
@inject('tokens', \Simplysmart\Polygon\Theme\ThemeTokens::class)
<div class="pg-demo__scroll" tabindex="0" role="region" aria-label="Tokeny typografii">
    <table class="pg-table">
        <thead><tr><th>Token</th><th>Wartość</th></tr></thead>
        <tbody>
            @foreach ($tokens->base() as $token => $value)
                @continue(! str_contains($token, 'typeface') && ! str_contains($token, 'typescale'))
                <tr><td class="pg-demo__mono">{{ $token }}</td><td class="pg-demo__mono">{{ $value }}</td></tr>
            @endforeach
        </tbody>
    </table>
</div>
```
