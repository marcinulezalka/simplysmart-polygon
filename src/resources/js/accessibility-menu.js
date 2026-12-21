/**
 * This file is part of simplysmart/polygon.
 *
 * Copyright (c) 2026 Marcin Ulezalka <marcin.ulezalka@simplysmart.pl>
 *
 * Licensed under the Simplysmart Restricted Source License 1.0.
 * See the LICENSE file distributed with this source code.
 */

import { applyTheme, savePreference } from './preferences.js';

const STANDARD_CONTRAST = 'standard';

/**
 * Okno „Dostępność” (views/prelaunch/partials/header.blade.php): przycisk z symbolem dostępności rozwija kartę z trzema
 * grupami radiowymi — rozmiar tekstu A / AA / AAA (`data-font-size` na `<html>`, ciasteczko `data-pg-size-cookie`),
 * kontrast standardowy / WCAG / WCAG duży kontrast i paleta motywu (Enums\ColorTheme::isPalette(), lista `pg-palette`
 * czytana z DOM-u, bez nazw palet na sztywno w JS) — obie sterują tym samym `applyTheme()` i ciasteczkiem
 * `data-pg-theme-cookie`, bo paleta zastępuje kontrast. „Standardowy” wraca do ostatniego trybu z przełącznika
 * auto / jasny / ciemny (na starcie `auto`, jeśli strona weszła w trybie WCAG albo z paletą).
 * Zmiany działają od razu; karta zostaje otwarta, więc można ustawić kilka rzeczy naraz. „Przywróć domyślne” wraca do
 * rozmiaru A i trybu `auto`. Zamyka ją krzyżyk albo „Gotowe”, Escape
 * (fokus wraca na przycisk), kliknięcie poza oknem albo wyjście z niego fokusem. Bez JS okno jest ukryte.
 *
 * @param {{ root?: string }} [options]
 */
export function initAccessibilityMenu(options = {}) {
    const { root: rootSelector = '[data-pg-a11y-menu]' } = options;
    const html = document.documentElement;
    const isWcag = (theme) => theme.startsWith('wcag');

    document.querySelectorAll(rootSelector).forEach((menu) => {
        const toggle = menu.querySelector('[data-pg-a11y-toggle]');
        const panel = menu.querySelector('[data-pg-a11y-panel]');
        const contrastInputs = [...menu.querySelectorAll('input[name="pg-contrast"]')];
        const paletteInputs = [...menu.querySelectorAll('input[name="pg-palette"]')];
        const paletteValues = new Set(paletteInputs.map((input) => input.value));
        const isPalette = (theme) => paletteValues.has(theme);

        if (!toggle || !panel) {
            return;
        }

        let baseTheme = (isWcag(html.dataset.theme ?? '') || isPalette(html.dataset.theme ?? '')) ? 'auto' : (html.dataset.theme ?? 'auto');

        const setOpen = (open) => {
            panel.hidden = !open;
            toggle.setAttribute('aria-expanded', String(open));

            if (open) {
                panel.querySelector('input:checked')?.focus();
            }
        };

        const close = (returnFocus) => {
            setOpen(false);

            if (returnFocus) {
                toggle.focus();
            }
        };

        menu.hidden = false;
        toggle.addEventListener('click', () => setOpen(panel.hidden));
        menu.querySelectorAll('[data-pg-a11y-close]').forEach((button) => button.addEventListener('click', () => close(true)));

        menu.querySelector('[data-pg-a11y-reset]')?.addEventListener('click', () => {
            const defaultSize = menu.querySelector('input[name="pg-font-size"]');

            if (defaultSize instanceof HTMLInputElement) {
                defaultSize.checked = true;
                html.dataset.fontSize = defaultSize.value;
                savePreference(menu.dataset.pgSizeCookie, defaultSize.value);
            }

            applyTheme(menu.dataset.pgThemeCookie, 'auto');
        });

        panel.addEventListener('change', (event) => {
            const input = event.target;

            if (!(input instanceof HTMLInputElement) || !input.checked) {
                return;
            }

            if (input.name === 'pg-font-size') {
                html.dataset.fontSize = input.value;
                savePreference(menu.dataset.pgSizeCookie, input.value);
            } else if (input.name === 'pg-contrast') {
                applyTheme(menu.dataset.pgThemeCookie, input.value === STANDARD_CONTRAST ? baseTheme : input.value);
            } else if (input.name === 'pg-palette') {
                applyTheme(menu.dataset.pgThemeCookie, input.value);
            }
        });

        document.addEventListener('polygon:theme', (event) => {
            const theme = String(event.detail);

            if (!isWcag(theme) && !isPalette(theme)) {
                baseTheme = theme;
            }

            contrastInputs.forEach((input) => {
                input.checked = input.value === (isWcag(theme) ? theme : STANDARD_CONTRAST);
            });

            paletteInputs.forEach((input) => {
                input.checked = input.value === theme;
            });
        });

        menu.addEventListener('keydown', (event) => {
            if (event.key === 'Escape' && !panel.hidden) {
                event.stopPropagation();
                close(true);
            }
        });

        document.addEventListener('click', (event) => {
            if (!panel.hidden && !menu.contains(event.target)) {
                close(false);
            }
        });

        menu.addEventListener('focusout', (event) => {
            if (!panel.hidden && event.relatedTarget instanceof Node && !menu.contains(event.relatedTarget)) {
                close(false);
            }
        });
    });
}
