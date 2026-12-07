/**
 * This file is part of simplysmart/polygon.
 *
 * Copyright (c) 2026 Marcin Ulezalka <marcin.ulezalka@simplysmart.pl>
 *
 * Licensed under the Simplysmart Restricted Source License 1.0.
 * See the LICENSE file distributed with this source code.
 */


/**
 * Podpowiedzi przewijania pasków zakładek w bok (`.pg-tabs`): `data-pg-scroll-before` i `data-pg-scroll-after`, gdy
 * z danej strony jest ukryta treść — CSS wygasza wtedy krawędź, żeby było widać, że pasek się przewija.
 * Bieżąca zakładka (`aria-current`) przewija się do widoku, więc na wąskim ekranie zawsze widać, gdzie jesteś.
 */
const EDGE = 2;

const mark = (scroller) => {
    const max = scroller.scrollWidth - scroller.clientWidth;
    scroller.toggleAttribute('data-pg-scroll-before', scroller.scrollLeft > EDGE);
    scroller.toggleAttribute('data-pg-scroll-after', scroller.scrollLeft < max - EDGE);
};

export function initScrollHints(root = document) {
    const scrollers = [...root.querySelectorAll('.pg-tabs')];

    scrollers.forEach((scroller) => {
        const current = scroller.querySelector('[aria-current]');

        if (current !== null) {
            const box = scroller.getBoundingClientRect();
            const tab = current.getBoundingClientRect();
            scroller.scrollLeft += tab.left - box.left - (box.width - tab.width) / 2;
        }

        mark(scroller);
        scroller.addEventListener('scroll', () => mark(scroller), { passive: true });
    });

    if (typeof ResizeObserver !== 'undefined') {
        const observer = new ResizeObserver((entries) => entries.forEach((entry) => mark(entry.target)));
        scrollers.forEach((scroller) => observer.observe(scroller));
    }
}
