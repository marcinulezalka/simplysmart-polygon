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
 * Zapisuje preferencję wyglądu (tryb kolorów, rozmiar tekstu) w ciasteczku na rok — czyta je serwer
 * (View\ColorThemePreference, View\FontSizePreference), więc kolejne strony renderują się od razu w wybranym stanie.
 *
 * @param {string | undefined} cookie
 * @param {string} value
 */
export function savePreference(cookie, value) {
    if (!cookie) {
        return;
    }

    const secure = window.location.protocol === 'https:' ? '; secure' : '';
    document.cookie = `${cookie}=${encodeURIComponent(value)}; path=/; max-age=${YEAR_SECONDS}; samesite=lax${secure}`;
}

/**
 * Ustawia tryb kolorów (Enums\ColorTheme) w `data-theme` na `<html>`, zapisuje go i ogłasza zdarzeniem `polygon:theme`
 * na `document` (`detail` — nowy tryb): przełącznik trybów i okno „Dostępność” synchronizują na nie swoje zaznaczenia,
 * a strona startowa wyłącza albo przywraca animację (resources/js/prelaunch.js).
 *
 * @param {string | undefined} cookie
 * @param {string} theme
 */
export function applyTheme(cookie, theme) {
    document.documentElement.dataset.theme = theme;
    savePreference(cookie, theme);
    document.dispatchEvent(new CustomEvent('polygon:theme', { detail: theme }));
}
