/**
 * This file is part of simplysmart/polygon.
 *
 * Copyright (c) 2026 Marcin Ulezalka <marcin.ulezalka@simplysmart.pl>
 *
 * Licensed under the Simplysmart Restricted Source License 1.0.
 * See the LICENSE file distributed with this source code.
 */

const YEAR_SECONDS = 31_536_000;

/**
 * Przełącznik trybu kolorów auto / jasny / ciemny / WCAG / WCAG duży kontrast (views/prelaunch/partials/header.blade.php,
 * Enums\ColorTheme): grupa radiowa, której zaznaczenie i przesuwany wskaźnik rysuje sam CSS. Skrypt pokazuje przełącznik
 * (bez JS jest ukryty), a wybór ustawia w `data-theme` na `<html>` i zapisuje w ciasteczku `data-pg-theme-cookie`
 * (View\ColorThemePreference, wspólne ze strefami), więc kolejne strony renderują się od razu w wybranym trybie; `auto`
 * zostawia decyzję systemowi (`prefers-color-scheme` i `prefers-contrast` w motywach). Zmianę ogłasza zdarzeniem
 * `polygon:theme` na `document` (`detail` — nowy tryb), na które strona startowa wyłącza albo przywraca animację
 * (resources/js/prelaunch.js).
 *
 * @param {{ root?: string }} [options]
 */
export function initThemeToggle(options = {}) {
    const { root: rootSelector = '[data-pg-theme-switch]' } = options;

    document.querySelectorAll(rootSelector).forEach((group) => {
        const cookie = group.dataset.pgThemeCookie;

        group.hidden = false;
        group.addEventListener('change', (event) => {
            const input = event.target;

            if (!(input instanceof HTMLInputElement) || !input.checked) {
                return;
            }

            const secure = window.location.protocol === 'https:' ? '; secure' : '';
            document.documentElement.dataset.theme = input.value;

            if (cookie) {
                document.cookie = `${cookie}=${encodeURIComponent(input.value)}; path=/; max-age=${YEAR_SECONDS}; samesite=lax${secure}`;
            }

            document.dispatchEvent(new CustomEvent('polygon:theme', { detail: input.value }));
        });
    });
}
