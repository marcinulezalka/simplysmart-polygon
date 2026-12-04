# Design system

- [Zakres](#scope)
- [Co dziedziczą strony powyżej](#inheritance)
- [Nowa strona](#add-page)

Preview to motyw Material Design 3 strefy `polygon` na żywo: każdy przykład stoi nad swoim kodem i reaguje na tryb kolorystyczny oraz rozmiar tekstu z nagłówka.

<a name="scope"></a>
## Zakres

Motyw to tokeny systemowe M3 (`--md-sys-*`, `--md-ref-*`) i komponenty M3 w klasach `.pg-*`. Używają go ekrany logowania i konta, dokumentacja i strona przed premierą; strefa z własnym motywem go nie ładuje. Mechanizmy stref (toasty, dzwonek, panel akcji) mają poza motywem tylko układ, więc taka strefa maluje je swoimi tokenami i pokazuje na własnych stronach Preview.

<a name="inheritance"></a>
## Co dziedziczą strony powyżej

Spis idzie od podstaw, przez komponenty, do całego motywu. Poniższe zasady obowiązują na każdej z tych stron, więc komponenty ich nie powtarzają.

| Zasada | Co dają |
| --- | --- |
| [Bazowe zasady UI stref](../docs/assety.md#bazowe-zasady-ui-stref) | kształty, elevation, powierzchnie, przyciski i kroje M3 |
| [Tryby kolorystyczne](colors.md#modes) | wartości tokenów w każdym trybie |
| [Rozmiar tekstu](typography.md#sizes) | skalę wszystkich wymiarów w `rem` |
| [Responsywność](responsive.md) | układ według klas okna M3 |
| [WCAG 2.2](wcag.md) | fokus, kontrast, cel dotyku, ruch i wymuszone kolory |

<a name="add-page"></a>
## Nowa strona

Jak dopisać stronę i przykład: [Wiki, Docs i Preview](../docs/dokumentacja.md). Podstawy i komponenty trafiają do swojej grupy, a opis wspólny dla wielu stron — do zasad globalnych.
