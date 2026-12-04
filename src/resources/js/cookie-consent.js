/**
 * This file is part of simplysmart/polygon.
 *
 * Copyright (c) 2026 Marcin Ulezalka <marcin.ulezalka@simplysmart.pl>
 *
 * Licensed under the Simplysmart Restricted Source License 1.0.
 * See the LICENSE file distributed with this source code.
 */

const DAY_SECONDS = 86_400;

/**
 * Zgoda na pliki cookies (views/prelaunch/partials/consent.blade.php): pasek przy pierwszej wizycie, okno „Ustawienia
 * cookies” z kategoriami (Consent\ConsentCategory) otwierane każdym `[data-pg-consent-open]` na stronie (stopka, polityka
 * cookies) i zapis wyboru w ciasteczku `data-pg-consent-cookie` (Consent\ConsentCookie: JSON z wersją, datą i
 * kategoriami). Stan zgody idzie do Google Consent Mode v2 (`gtag('consent', 'default' | 'update', …)` przez
 * `window.dataLayer`) i jako zdarzenie `polygon:consent` na `document` (`detail` — kategoria → zgoda), więc narzędzie
 * analityczne dodane do strony startuje dopiero po zgodzie. Wybór starszej wersji niż `data-pg-consent-version` jest
 * nieważny — pasek pyta ponownie. Każda decyzja z losowym identyfikatorem zgody (UUID w ciasteczku, `id`) idzie też do
 * rejestru zgód pod `data-pg-consent-record` (Consent\ConsentRegistry, z tokenem `data-pg-consent-token`); błąd zapisu
 * nie blokuje wyboru.
 *
 * @param {{ root?: string }} [options]
 */
export function initCookieConsent(options = {}) {
    const { root: rootSelector = '[data-pg-consent]' } = options;

    document.querySelectorAll(rootSelector).forEach((root) => {
        const cookieName = root.dataset.pgConsentCookie;

        if (!cookieName) {
            return;
        }

        const version = Number(root.dataset.pgConsentVersion) || 1;
        const lifetimeDays = Number(root.dataset.pgConsentDays) || 180;
        const bar = root.querySelector('[data-pg-consent-bar]');
        const dialog = root.querySelector('[data-pg-consent-dialog]');
        const form = root.querySelector('[data-pg-consent-form]');
        const statusEl = root.querySelector('[data-pg-consent-status]');
        const switches = [...root.querySelectorAll('[data-pg-consent-category]')];
        const openers = [...document.querySelectorAll('[data-pg-consent-open]')];

        /** @type {Record<string, { required: boolean, signals: string[] }>} */
        let categories = {};

        try {
            categories = JSON.parse(root.dataset.pgConsentCategories || '{}');
        } catch {
            categories = {};
        }

        window.dataLayer = window.dataLayer || [];

        function gtag() {
            // Consent Mode czyta obiekt `arguments`, nie tablicę — tak jak oficjalny fragment gtag.js.
            window.dataLayer.push(arguments);
        }

        /** @param {(key: string) => boolean} granted */
        const choiceOf = (granted) => Object.fromEntries(
            Object.entries(categories).map(([key, category]) => [key, category.required || granted(key)]),
        );

        /** @param {Record<string, boolean>} choice */
        const signalsOf = (choice) => {
            const signals = {};

            Object.entries(categories).forEach(([key, category]) => {
                category.signals.forEach((signal) => {
                    signals[signal] = choice[key] ? 'granted' : 'denied';
                });
            });

            return signals;
        };

        /** @returns {Record<string, unknown> | null} */
        const readStored = () => {
            const row = document.cookie.split('; ').find((entry) => entry.startsWith(`${cookieName}=`));

            if (!row) {
                return null;
            }

            try {
                const stored = JSON.parse(decodeURIComponent(row.slice(cookieName.length + 1)));

                return stored && typeof stored === 'object' ? stored : null;
            } catch {
                return null;
            }
        };

        /** @returns {Record<string, boolean> | null} */
        const readChoice = () => {
            const stored = readStored();

            return stored && stored.v === version ? choiceOf((key) => stored[key] === true) : null;
        };

        const consentId = () => {
            const id = readStored()?.id;

            if (typeof id === 'string' && /^[0-9a-f-]{36}$/.test(id)) {
                return id;
            }

            return typeof crypto.randomUUID === 'function'
                ? crypto.randomUUID()
                : '10000000-1000-4000-8000-100000000000'.replace(/[018]/g, (c) => (c ^ (crypto.getRandomValues(new Uint8Array(1))[0] & (15 >> (c / 4)))).toString(16));
        };

        /**
         * @param {string} id
         * @param {string} decision
         * @param {Record<string, boolean>} choice
         */
        const record = (id, decision, choice) => {
            const url = root.dataset.pgConsentRecord;

            if (!url) {
                return;
            }

            fetch(url, {
                method: 'POST',
                headers: { Accept: 'application/json', 'Content-Type': 'application/json', 'X-CSRF-TOKEN': root.dataset.pgConsentToken || '' },
                body: JSON.stringify({ consent_id: id, version, decision, categories: Object.keys(choice).filter((key) => choice[key]) }),
                keepalive: true,
            }).catch(() => {});
        };

        const announce = (choice) => {
            document.dispatchEvent(new CustomEvent('polygon:consent', { detail: choice }));
        };

        /**
         * @param {Record<string, boolean>} choice
         * @param {'accepted' | 'rejected' | 'customized'} decision
         */
        const saveChoice = (choice, decision) => {
            const id = consentId();
            const value = encodeURIComponent(JSON.stringify({ v: version, id, at: new Date().toISOString(), ...choice }));
            const secure = window.location.protocol === 'https:' ? '; secure' : '';

            document.cookie = `${cookieName}=${value}; max-age=${lifetimeDays * DAY_SECONDS}; path=/; samesite=lax${secure}`;
            gtag('consent', 'update', signalsOf(choice));
            announce(choice);
            record(id, decision, choice);

            if (bar) {
                bar.hidden = true;
            }

            if (dialog?.open) {
                dialog.close();
            }

            if (statusEl) {
                statusEl.textContent = root.dataset.pgConsentSaved || '';
            }
        };

        const syncSwitches = () => {
            const choice = readChoice();

            switches.forEach((input) => {
                const category = categories[input.value];
                input.checked = Boolean(category?.required || choice?.[input.value]);
            });
        };

        const openSettings = () => {
            if (!dialog) {
                return;
            }

            syncSwitches();

            if (typeof dialog.showModal === 'function') {
                dialog.showModal();
            } else {
                dialog.setAttribute('open', '');
            }
        };

        const stored = readChoice();
        gtag('consent', 'default', signalsOf(stored ?? choiceOf(() => false)));

        if (stored) {
            announce(stored);
        }

        if (bar) {
            bar.hidden = stored !== null;
        }

        openers.forEach((button) => {
            button.hidden = false;
            button.addEventListener('click', openSettings);
        });

        root.querySelectorAll('[data-pg-consent-accept]').forEach((button) => {
            button.addEventListener('click', () => saveChoice(choiceOf(() => true), 'accepted'));
        });

        root.querySelectorAll('[data-pg-consent-reject]').forEach((button) => {
            button.addEventListener('click', () => saveChoice(choiceOf(() => false), 'rejected'));
        });

        root.querySelector('[data-pg-consent-close]')?.addEventListener('click', () => dialog?.close());

        form?.addEventListener('submit', (event) => {
            event.preventDefault();
            const checked = new Set(switches.filter((input) => input.checked).map((input) => input.value));
            saveChoice(choiceOf((key) => checked.has(key)), 'customized');
        });

        dialog?.addEventListener('click', (event) => {
            if (event.target === dialog) {
                dialog.close();
            }
        });
    });
}
