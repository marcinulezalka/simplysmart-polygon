# Responsywność

- [Klasy okna](#window-classes)
- [Zasady](#rules)

Układy dopasowują się do klas okna Material Design 3, nie do urządzeń. Zmniejsz okno albo powiększ tekst, a przykłady i ta strona przełożą się same.

<a name="window-classes"></a>
## Klasy okna

| Klasa | Szerokość | Układ |
| --- | --- | --- |
| compact | < 600 px (`37.5rem`) | jedna kolumna; nawigacja dolna albo szuflada modalna; karta logowania na całe okno |
| medium | 600–839 px | jedna kolumna z marginesami; pasek nawigacji albo szuflada modalna |
| expanded | 840–1199 px (`52.5rem`) | stała szuflada obok treści |
| large | 1200–1599 px (`75rem`) | trzy kolumny: szuflada, treść, spis treści strony |
| extra-large | ≥ 1600 px | jak large, treść ograniczona do czytelnej szerokości |

<a name="rules"></a>
## Zasady

- Progi w `rem`, więc powiększony tekst (`aa`, `aaa`, zoom przeglądarki) przełącza układ na węższy, zamiast ucinać treść.
- Bez poziomego przewijania strony przy 320 px szerokości (WCAG 1.4.10); szerokie tabele przewijają się we własnym regionie z fokusem ([Tabele](tables.md#wide)), a w panelu układają wiersze w karty ([Tabele](tables.md#stack)).
- Tekst w `rem` i bez stałych wysokości bloków tekstu, więc zwiększone odstępy liter, słów i wierszy nie gubią treści (WCAG 1.4.12).
- Cel dotyku każdej kontrolki co najmniej 24 × 24 px, przycisków 48 × 48 px (WCAG 2.5.8).
- Treść czytelna do 75 znaków w wierszu.
