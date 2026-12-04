# WCAG 2.2

- [Fokus](#focus)
- [Kontrast](#contrast)
- [Cel dotyku](#target)
- [Ruch](#motion)
- [Wymuszone kolory](#forced-colors)
- [Formularze i logowanie](#forms)

Motyw Material Design 3 strefy `polygon` spełnia WCAG 2.2 na poziomie AA w każdym trybie, a tryb `wcag-contrast` — wymagania kontrastu AAA.

<a name="focus"></a>
## Fokus

Obrys 3 px w kolorze `--md-sys-color-focus-ring` z odstępem 2 px — kontrast co najmniej 3:1 do tła (2.4.7, 2.4.13). Przyklejony górny pasek nie zasłania elementu z fokusem: strona przewija się z zapasem (`scroll-padding-top`, 2.4.11). Pierwszy element strony to odnośnik „Przejdź do treści” (2.4.1).

```blade preview
<div class="pg-demo">
    <button class="pg-button" type="button">Przejdź tu klawiszem Tab</button>
    <button class="pg-button pg-button--outlined" type="button">I tu</button>
</div>
```

<a name="contrast"></a>
## Kontrast

Tekst i pary `on-*` co najmniej 4.5:1 (w `wcag-contrast` 7:1), obrysy kontrolek 3:1 — w każdym trybie, sprawdza to test motywu. Szczegóły: [Kolory](colors.md#contrast).

<a name="target"></a>
## Cel dotyku

Każda kontrolka ma cel co najmniej 24 × 24 px (2.5.8); przyciski i przyciski z ikoną — 48 × 48 px (wzór M3), także gdy widać je mniejsze.

<a name="motion"></a>
## Ruch

Przy `prefers-reduced-motion` przejścia i animacje są wyłączone; w trybach WCAG nie ma ruchu, który startuje sam (2.2.2, 2.3.3).

<a name="forced-colors"></a>
## Wymuszone kolory

W trybie kontrastu systemu (`forced-colors`) przyciski, karty, menu i okna dostają ramkę w kolorze systemu, a bieżąca pozycja i zaznaczenie — kolor `Highlight`.

<a name="forms"></a>
## Formularze i logowanie

Każde pole ma etykietę, błąd jest tekstem z ikoną powiązanym przez `aria-describedby` (1.3.1, 3.3.1). Kod z e-maila i PIN można wkleić i uzupełnić automatycznie (`autocomplete="one-time-code"`, menedżer haseł) — logowanie nie wymaga zapamiętywania ani przepisywania (3.3.8).
