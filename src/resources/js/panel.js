/**
 * This file is part of simplysmart/polygon.
 *
 * Copyright (c) 2026 Marcin Ulezalka <marcin.ulezalka@simplysmart.pl>
 *
 * Licensed under the Simplysmart Restricted Source License 1.0.
 * See the LICENSE file distributed with this source code.
 */

import { saveAccountPreference, savePreference } from './preferences.js';
import { stackTables } from './responsive-tables.js';
import { initScrollHints } from './scroll-hints.js';
import './rich-text.js';
import './attributes-editor.js';

/**
 * Layout panelu zarządzania: tryb koloru i rozmiar tekstu (ciasteczka wspólne ze strefami i wygląd konta), szuflada nawigacji modalna
 * na wąskim ekranie i tło górnego paska po przewinięciu. Bez JS panel zostaje używalny (szuflada nad treścią).
 */
const root = document.documentElement;
const body = document.body;

document.querySelectorAll('[data-pg-panel-preference]').forEach((select) => select.addEventListener('change', () => {
    root.dataset[select.dataset.pgPanelPreference] = select.value;
    savePreference(select.dataset.pgPanelCookie, select.value);
    saveAccountPreference(select.closest('[data-pg-panel-settings]'), select.dataset.pgPanelPreference, select.value);
}));
document.querySelector('[data-pg-panel-settings]')?.removeAttribute('hidden');

const menu = document.querySelector('[data-pg-panel-menu]');
const drawer = document.getElementById('pg-panel-nav');
if (menu && drawer) {
    // Szuflada modalna (M3): po otwarciu fokus na bieżącej sekcji, zamyka ją Escape i kliknięcie poza nią.
    const setOpen = (open) => {
        body.classList.toggle('is-menu-open', open);
        menu.setAttribute('aria-expanded', String(open));
        if (open) {
            (drawer.querySelector('[aria-current]') ?? drawer.querySelector('a'))?.focus();
        }
    };
    body.classList.add('has-menu');
    menu.hidden = false;
    menu.addEventListener('click', () => setOpen(!body.classList.contains('is-menu-open')));
    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape' && body.classList.contains('is-menu-open')) {
            setOpen(false);
            menu.focus();
        }
    });
    document.addEventListener('click', (event) => {
        if (body.classList.contains('is-menu-open') && !drawer.contains(event.target) && !menu.contains(event.target)) {
            setOpen(false);
        }
    });
}

// Menu „więcej” na liście zadań (<details data-pg-task-menu>): otwarte jest najwyżej jedno, zamyka je kliknięcie obok
// i Escape (fokus wraca na przycisk). Bez JS menu działa jak zwykłe <details>.
const taskMenus = [...document.querySelectorAll('[data-pg-task-menu]')];
if (taskMenus.length > 0) {
    taskMenus.forEach((details) => details.addEventListener('toggle', () => {
        if (details.open) {
            taskMenus.filter((other) => other !== details).forEach((other) => { other.open = false; });
        }
    }));
    document.addEventListener('click', (event) => taskMenus.forEach((details) => {
        if (details.open && !details.contains(event.target)) {
            details.open = false;
        }
    }));
    document.addEventListener('keydown', (event) => {
        const open = taskMenus.find((details) => details.open);
        if (event.key === 'Escape' && open) {
            open.open = false;
            open.querySelector('summary')?.focus();
        }
    });
}

const bar = document.querySelector('[data-pg-panel-bar]');
const markScrolled = () => bar?.classList.toggle('is-scrolled', window.scrollY > 0);
document.addEventListener('scroll', markScrolled, { passive: true });
markScrolled();

stackTables();
initScrollHints();
