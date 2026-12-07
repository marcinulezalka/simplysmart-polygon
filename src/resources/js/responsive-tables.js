/**
 * This file is part of simplysmart/polygon.
 *
 * Copyright (c) 2026 Marcin Ulezalka <marcin.ulezalka@simplysmart.pl>
 *
 * Licensed under the Simplysmart Restricted Source License 1.0.
 * See the LICENSE file distributed with this source code.
 */


/**
 * Tabele `.pg-table` na wąskim ekranie (panel.scss, klasa okna compact): każda komórka dostaje w `data-label` nagłówek
 * swojej kolumny, a tabela — `data-pg-stack`, więc CSS układa wiersze jako karty „etykieta — wartość” zamiast przewijać
 * je w bok. Kolumna z nagłówkiem tylko dla czytnika ekranu (np. akcje) zostaje bez etykiety. Bez JS tabela przewija się
 * w `.pg-table-wrap` jak dotąd. Tabela z `data-pg-table-scroll` zostaje przewijana (np. dane do porównania w kolumnach).
 */
const visibleText = (cell) => {
    const copy = cell.cloneNode(true);
    copy.querySelectorAll('.pg-visually-hidden').forEach((hidden) => hidden.remove());

    return copy.textContent.replace(/\s+/g, ' ').trim();
};

export function stackTables(root = document) {
    root.querySelectorAll('table.pg-table:not([data-pg-table-scroll]):not([data-pg-stack])').forEach((table) => {
        const headers = [...(table.tHead?.rows[0]?.cells ?? [])].flatMap((cell) => Array(cell.colSpan).fill(visibleText(cell)));

        if (headers.length === 0) {
            return;
        }

        [...table.tBodies].forEach((body) => [...body.rows].forEach((row) => {
            let column = 0;

            [...row.cells].forEach((cell) => {
                const label = headers[column] ?? '';
                column += cell.colSpan;

                if (label !== '' && !cell.hasAttribute('data-label')) {
                    cell.dataset.label = label;
                }
            });
        }));
        table.dataset.pgStack = '';
    });
}
