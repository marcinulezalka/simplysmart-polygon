# Tabele

- [Tabela](#table)
- [Szeroka tabela](#wide)
- [Tabela w panelu na telefonie](#stack)

Tabela danych M3: nagłówki `title-small`, wiersze 52 px, linie `outline-variant`, najechanie podświetla wiersz. Liczby wyrównane do prawej (`.pg-table__number`).

<a name="table"></a>
## Tabela

```blade preview
<table class="pg-table">
    <caption>Ostatnie faktury</caption>
    <thead><tr><th scope="col">Numer</th><th scope="col">Kontrahent</th><th scope="col" class="pg-table__number">Kwota</th><th scope="col">Stan</th></tr></thead>
    <tbody>
        <tr><td>FV/1</td><td>Sklep A</td><td class="pg-table__number">1 230,00 zł</td><td><span class="pg-badge pg-badge--success">Opłacona</span></td></tr>
        <tr><td>FV/2</td><td>Sklep B</td><td class="pg-table__number">89,90 zł</td><td><span class="pg-badge pg-badge--warning">Oczekuje</span></td></tr>
    </tbody>
</table>
```

<a name="wide"></a>
## Szeroka tabela

Na wąskim ekranie tabela przewija się w `.pg-table-wrap` z `tabindex="0"`, rolą `region` i nazwą — da się ją przewinąć klawiaturą, a strona nie przewija się w poziomie (WCAG 1.4.10, 2.1.1).

```blade preview
<div class="pg-table-wrap" tabindex="0" role="region" aria-label="Faktury">
    <table class="pg-table">
        <thead><tr><th scope="col">Numer</th><th scope="col">Kontrahent</th><th scope="col">NIP</th><th scope="col">Wystawiona</th><th scope="col">Termin</th><th scope="col" class="pg-table__number">Netto</th><th scope="col" class="pg-table__number">Brutto</th></tr></thead>
        <tbody>
            <tr><td>FV/1</td><td>Sklep A</td><td>5260000000</td><td>01.12.2026</td><td>15.12.2026</td><td class="pg-table__number">1 000,00</td><td class="pg-table__number">1 230,00</td></tr>
        </tbody>
    </table>
</div>
```

<a name="stack"></a>
## Tabela w panelu na telefonie

W panelu (`resources/js/panel.js`) `stackTables()` z `resources/js/responsive-tables.js` wpisuje każdej komórce nagłówek
jej kolumny w `data-label`, a tabeli — `data-pg-stack`. Poniżej 600 px (klasa okna compact) wiersz staje się kartą:
pierwsza komórka to tytuł, pozostałe — pary „etykieta — wartość”, komórka bez widocznego nagłówka (akcje) idzie na całą
szerokość z przyciskami do prawej. Nagłówki zostają dla czytników ekranu. Bez JS tabela przewija się w `.pg-table-wrap`.
Tabela, którą lepiej porównywać w kolumnach, dostaje `data-pg-table-scroll` i zostaje przewijana.

Pasek zakładek (`.pg-tabs`) przewija bieżącą zakładkę do widoku i wygasza krawędź, za którą są kolejne
(`initScrollHints()` z `resources/js/scroll-hints.js`).

