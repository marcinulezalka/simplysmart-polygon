# Layout dokumentacji

- [Kolumny](#columns)
- [Wąskie ekrany](#narrow)

Układ tej strony w Material Design 3: górny pasek z zakładkami systemów, spis bazowy jako szuflada nawigacji, treść i spis treści strony.

<a name="columns"></a>
## Kolumny

Od 1200 px (klasa large) trzy kolumny: szuflada, treść na `surface-container-lowest` z zaokrągleniem `large` i spis treści strony z wskaźnikiem bieżącej sekcji. Kolumny boczne są przyklejone i przewijają się same; treść ma do 75 znaków w wierszu.

<a name="narrow"></a>
## Wąskie ekrany

Poniżej 1200 px spis treści strony zwija się nad artykuł. Poniżej 840 px spis bazowy to szuflada modalna z przycisku w górnym pasku: fokus przechodzi na bieżącą pozycję, Esc i kliknięcie poza nią zamykają ją. Bez JS spis stoi nad treścią. Poniżej 600 px nazwa aplikacji ustępuje zakładkom, a ustawienia schodzą do osobnego wiersza.
