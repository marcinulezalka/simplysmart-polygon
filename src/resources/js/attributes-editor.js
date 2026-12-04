/**
 * This file is part of simplysmart/polygon.
 *
 * Copyright (c) 2026 Marcin Ulezalka <marcin.ulezalka@simplysmart.pl>
 *
 * Licensed under the Simplysmart Restricted Source License 1.0.
 * See the LICENSE file distributed with this source code.
 */

/**
 * Edytor pól dodatkowych (<x-polygon::attributes-editor>, [data-pg-attributes]): „Dodaj pole” dopisuje wiersz z <template>
 * i przenosi fokus na jego nazwę, „Usuń” usuwa wiersz i przenosi fokus na sąsiedni (albo na „Dodaj pole”); po każdej
 * zmianie wiersze są numerowane od zera, więc formularz wysyła je w kolejności listy. Pusta lista dostaje jeden pusty wiersz.
 */
const INDEX = '__INDEX__';

function initAttributesEditor(editor) {
    const list = editor.querySelector('[data-pg-attributes-list]');
    const template = editor.querySelector('[data-pg-attributes-template]');
    const add = editor.querySelector('[data-pg-attributes-add]');
    const field = editor.dataset.pgAttributesField;
    const idPrefix = editor.dataset.pgAttributesId;
    if (!list || !template || !add || !field || !idPrefix) {
        return;
    }

    const renumber = () => list.querySelectorAll('[data-pg-attributes-row]').forEach((row, index) => {
        row.querySelectorAll('[data-pg-attributes-part]').forEach((input) => {
            const part = input.dataset.pgAttributesPart;
            const id = `${idPrefix}-${index}-${part}`;
            input.name = `${field}[${index}][${part}]`;
            input.labels?.[0]?.setAttribute('for', id);
            input.id = id;
        });
    });

    const appendRow = () => {
        const fragment = template.content.cloneNode(true);
        fragment.querySelectorAll('[data-pg-attributes-part]').forEach((input) => {
            input.id = input.id.replace(INDEX, 'new');
        });
        list.append(fragment);
        const row = list.lastElementChild;
        wireRow(row);
        renumber();

        return row;
    };

    const wireRow = (row) => {
        const remove = row.querySelector('[data-pg-attributes-remove]');
        if (!remove) {
            return;
        }
        remove.hidden = false;
        remove.addEventListener('click', () => {
            const next = row.nextElementSibling ?? row.previousElementSibling;
            row.remove();
            if (!list.querySelector('[data-pg-attributes-row]')) {
                appendRow();
            }
            renumber();
            (next?.querySelector('[data-pg-attributes-part="name"]') ?? add).focus();
        });
    };

    list.querySelectorAll('[data-pg-attributes-row]').forEach(wireRow);
    add.hidden = false;
    add.addEventListener('click', () => appendRow().querySelector('[data-pg-attributes-part="name"]')?.focus());
}

document.querySelectorAll('[data-pg-attributes]').forEach(initAttributesEditor);
