/**
 * This file is part of simplysmart/polygon.
 *
 * Copyright (c) 2026 Marcin Ulezalka <marcin.ulezalka@simplysmart.pl>
 *
 * Licensed under the Simplysmart Restricted Source License 1.0.
 * See the LICENSE file distributed with this source code.
 */

import { applyTheme } from './preferences.js';

/**
 * Przełącznik trybu kolorów auto / jasny / ciemny (views/prelaunch/partials/header.blade.php, Enums\ColorTheme): grupa
 * radiowa, której zaznaczenie i przesuwany wskaźnik rysuje sam CSS. Skrypt pokazuje przełącznik (bez JS jest ukryty),
 * a wybór przekazuje do applyTheme() (`data-theme`, ciasteczko `data-pg-theme-cookie`, zdarzenie `polygon:theme`).
 * Tryby WCAG wybiera się w oknie „Dostępność” (resources/js/accessibility-menu.js) — wtedy żadna opcja nie jest
 * zaznaczona, a wskaźnik się chowa.
 *
 * @param {{ root?: string }} [options]
 */
export function initThemeToggle(options = {}) {
    const { root: rootSelector = '[data-pg-theme-switch]' } = options;

    document.querySelectorAll(rootSelector).forEach((group) => {
        const inputs = [...group.querySelectorAll('input[type="radio"]')];

        group.hidden = false;
        group.addEventListener('change', (event) => {
            const input = event.target;

            if (input instanceof HTMLInputElement && input.checked) {
                applyTheme(group.dataset.pgThemeCookie, input.value);
            }
        });

        document.addEventListener('polygon:theme', (event) => {
            inputs.forEach((input) => { input.checked = input.value === event.detail; });
        });
    });
}
