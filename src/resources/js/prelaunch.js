/**
 * This file is part of simplysmart/polygon.
 *
 * Copyright (c) 2026 Marcin Ulezalka <marcin.ulezalka@simplysmart.pl>
 *
 * Licensed under the Simplysmart Restricted Source License 1.0.
 * See the LICENSE file distributed with this source code.
 */

import { initCookieConsent } from './cookie-consent.js';
import { initAccessibilityMenu } from './accessibility-menu.js';
import { initThemeToggle } from './theme-toggle.js';

/**
 * Błyskawica publicznej strony startowej Polygon (views/prelaunch/show.blade.php): napełnia się do zadanego procentu
 * (`data-pg-progress`), pulsuje i pęka, ustępując miejsca formularzowi zapisu; bez interakcji po wygaśnięciu
 * formularza (`data-pg-wait-seconds`) wraca do napełniania. Z `prefers-reduced-motion`, w trybach WCAG (także `auto`
 * przy `prefers-contrast: more`) i na wąskim ekranie (`NARROW_QUERY`, ten sam próg co prelaunch.scss) strona od razu
 * pokazuje formularz, bez teatru i bez odliczania — nic nie rusza się samo (WCAG 2.2.2), procent i kroki od razu stoją
 * na docelowej wartości, podpowiedź o fiszkach (`data-pg-prelaunch-hint`) znika razem z błyskawicą, a „Zapisz się
 * teraz” przenosi fokus do pola e-maila; przełączenie trybu (`polygon:theme`, resources/js/preferences.js) albo
 * zmiana szerokości okna zatrzymuje lub wznawia cykl bez przeładowania. Zapis idzie fetchem do akcji formularza, bez
 * przeładowania strony.
 *
 * @param {{ root?: string }} [options]
 */
const NARROW_QUERY = '(max-width: 53.75rem)';

export function initPrelaunch(options = {}) {
    const { root: rootSelector = '[data-pg-prelaunch]' } = options;

    document.querySelectorAll(rootSelector).forEach((root) => {
        const stageEl = root.querySelector('[data-pg-prelaunch-stage]');
        const boltWrap = root.querySelector('[data-pg-prelaunch-bolt]');
        const spin = root.querySelector('[data-pg-prelaunch-spin]');
        const levels = [...root.querySelectorAll('[data-pg-prelaunch-level]')];
        const edgeLevels = [...root.querySelectorAll('[data-pg-prelaunch-level-edge]')];
        const glow = root.querySelector('[data-pg-prelaunch-glow]');
        const pctEl = root.querySelector('[data-pg-prelaunch-pct]');
        const steps = [...root.querySelectorAll('[data-pg-prelaunch-step]')];
        const hintEl = root.querySelector('[data-pg-prelaunch-hint]');
        const chips = [...root.querySelectorAll('[data-pg-prelaunch-chip]')];
        const form = root.querySelector('[data-pg-prelaunch-form]');
        const sent = root.querySelector('[data-pg-prelaunch-sent]');
        const errorEl = root.querySelector('[data-pg-prelaunch-error]');
        const submitButton = root.querySelector('[data-pg-prelaunch-submit]');
        const emailInput = root.querySelector('#pg-prelaunch-email');
        const emailControl = root.querySelector('[data-pg-prelaunch-email-control]');
        const emailAlert = root.querySelector('[data-pg-prelaunch-email-alert]');
        const emailErrorEl = root.querySelector('[data-pg-prelaunch-email-error]');
        const waitLabelEl = root.querySelector('[data-pg-prelaunch-wait-label]');
        const waitFillEl = root.querySelector('[data-pg-prelaunch-wait-fill]');
        const rechargeEl = root.querySelector('[data-pg-prelaunch-recharge]');
        const rechargeLabelEl = root.querySelector('[data-pg-prelaunch-recharge-label]');
        const ctas = [...root.querySelectorAll('[data-pg-prelaunch-cta]')];
        const closers = [...root.querySelectorAll('[data-pg-prelaunch-close]')];

        if (!stageEl || !boltWrap || levels.length === 0 || !form || !sent) {
            return;
        }

        let labels = {};

        try {
            labels = JSON.parse(root.dataset.pgLabels || '{}');
        } catch {
            labels = {};
        }

        const target = Math.max(1, Math.min(100, Number(root.dataset.pgProgress) || 73));
        const waitSeconds = Math.max(5, Math.min(60, Number(root.dataset.pgWaitSeconds) || 15));
        // Start (100%): po pęknięciu formularz zostaje — bez paska odliczania i bez powrotu do napełniania.
        const launched = target >= 100;
        const waitEl = root.querySelector('[data-pg-prelaunch-wait]');

        if (launched && waitEl) {
            waitEl.hidden = true;
        }
        const MS = { fill: 4200, hold: 1400, crack: 1100, reset: 700 };
        const reduceMotion = window.matchMedia?.('(prefers-reduced-motion: reduce)').matches ?? false;
        const moreContrast = window.matchMedia?.('(prefers-contrast: more)');
        const narrow = window.matchMedia?.(NARROW_QUERY);

        // Tryby WCAG (także `auto` przy `prefers-contrast: more`) to wybór dostępności: bez ruchu, który startuje sam (WCAG 2.2.2).
        const isWcagTheme = () => {
            const theme = document.documentElement.dataset.theme ?? '';

            return theme.startsWith('wcag') || (theme === 'auto' && Boolean(moreContrast?.matches));
        };
        const isStill = () => reduceMotion || isWcagTheme() || Boolean(narrow?.matches);

        let raf = null;
        let timer = null;
        let waitInterval = null;
        let waitRemainingMs = 0;

        const clearTimers = () => {
            if (raf) {
                cancelAnimationFrame(raf);
            }

            if (timer) {
                clearTimeout(timer);
            }

            if (waitInterval) {
                clearInterval(waitInterval);
            }

            raf = null;
            timer = null;
            waitInterval = null;
        };

        const setLevel = (pct) => {
            pctEl.textContent = String(Math.round(pct));
            const y = (340 - 330 * pct / 100).toFixed(1);
            levels.forEach((el) => { el.style.transform = `translateY(${y}px)`; });
            edgeLevels.forEach((el) => { el.setAttribute('y', y); });
            glow.style.opacity = Math.min(1, 0.25 + 0.6 * pct / 100).toFixed(2);
        };

        const markSteps = (pct) => {
            steps.forEach((step) => {
                const done = pct >= Number(step.dataset.pgPrelaunchStep);
                step.querySelector('.pg-prelaunch__step-mark--done').hidden = !done;
                step.querySelector('.pg-prelaunch__step-mark--todo').hidden = done;
                step.classList.toggle('is-done', done);
            });
        };

        const setEmailError = (message) => {
            const text = message ?? '';

            if (emailErrorEl) {
                emailErrorEl.textContent = text;
                emailErrorEl.hidden = text === '';
            }

            if (emailAlert) {
                emailAlert.hidden = text === '';
            }

            if (emailControl) {
                emailControl.classList.toggle('pg-text-field--invalid', text !== '');
            }
        };

        emailInput?.addEventListener('input', () => setEmailError(null));

        const revealChips = (visible) => chips.forEach((chip) => chip.classList.toggle('is-visible', visible));

        const closeChips = () => chips.forEach((chip) => {
            chip.classList.remove('is-open');
            chip.setAttribute('aria-expanded', 'false');
            chip.querySelector('[data-pg-prelaunch-chip-desc]').hidden = true;
        });

        const PHASES = ['filling', 'holding', 'cracking', 'waiting', 'resetting'];

        const setPhaseClass = (phase) => {
            PHASES.forEach((name) => stageEl.classList.remove(`is-${name}`));
            stageEl.classList.add(`is-${phase}`);
        };

        const showStage = (visible) => {
            boltWrap.hidden = !visible;
        };

        function startFill() {
            clearTimers();
            closeChips();
            revealChips(false);
            sent.hidden = true;
            form.hidden = true;

            if (rechargeEl) {
                rechargeEl.hidden = true;
            }

            showStage(true);
            setPhaseClass('filling');
            setLevel(0);
            markSteps(0);

            if (spin) {
                spin.style.transform = 'rotateY(0deg)';
            }

            const start = performance.now();
            const ease = (k) => 1 - (1 - k) ** 3;

            const tick = (now) => {
                // Znacznik klatki z requestAnimationFrame bywa wcześniejszy niż `start` (performance.now()), więc
                // k < 0 dawałoby ujemny procent („-1%”) — postęp ograniczony do przedziału 0–1.
                const k = Math.min(1, Math.max(0, (now - start) / MS.fill));
                const pct = ease(k) * target;
                setLevel(pct);
                markSteps(pct);
                chips.forEach((chip, i) => chip.classList.toggle('is-visible', k >= (i + 1) / (chips.length + 1)));

                if (spin) {
                    spin.style.transform = `rotateY(${(ease(k) * 360).toFixed(1)}deg)`;
                }

                if (k < 1) {
                    raf = requestAnimationFrame(tick);

                    return;
                }

                setPhaseClass('holding');
                timer = setTimeout(startCrack, MS.hold);
            };

            raf = requestAnimationFrame(tick);
        }

        function startCrack() {
            setPhaseClass('cracking');
            timer = setTimeout(() => enterWait(waitSeconds), MS.crack);
        }

        function engaged() {
            if (document.activeElement && form.contains(document.activeElement)) {
                return true;
            }

            if (emailInput && emailInput.value !== '') {
                return true;
            }

            return [...form.querySelectorAll('input[type="checkbox"]')].some((box) => box.checked);
        }

        function updateWaitLabel() {
            const text = engaged()
                ? (labels.waitPaused ?? '')
                : (labels.waitCountdown ?? '').replace('%SECONDS%', String(Math.max(1, Math.ceil(waitRemainingMs / 1000))));

            waitLabelEl.textContent = text;

            if (rechargeLabelEl) {
                rechargeLabelEl.textContent = text;
            }
        }

        function enterWait(seconds) {
            clearTimers();
            closeChips();
            setPhaseClass('waiting');
            showStage(false);
            form.hidden = false;
            errorEl.hidden = true;

            if (launched) {
                return;
            }

            if (rechargeEl) {
                rechargeEl.hidden = false;
            }
            waitRemainingMs = seconds * 1000;
            updateWaitLabel();
            waitFillEl.style.width = '100%';

            waitInterval = setInterval(() => {
                if (engaged()) {
                    updateWaitLabel();

                    return;
                }

                waitRemainingMs = Math.max(0, waitRemainingMs - 250);
                waitFillEl.style.width = `${(waitRemainingMs / (seconds * 1000) * 100).toFixed(1)}%`;
                updateWaitLabel();

                if (waitRemainingMs <= 0) {
                    startReset();
                }
            }, 250);
        }

        function startReset() {
            clearTimers();
            setPhaseClass('resetting');
            form.hidden = true;
            showStage(true);
            setLevel(0);
            timer = setTimeout(startFill, MS.reset);
        }

        let still = false;

        ctas.forEach((button) => button.addEventListener('click', () => {
            if (still) {
                emailInput?.focus();

                return;
            }

            enterWait(waitSeconds);
        }));
        closers.forEach((button) => button.addEventListener('click', startReset));

        chips.forEach((chip) => chip.addEventListener('click', () => {
            const opening = chip.classList.contains('is-open') === false;
            closeChips();

            if (opening) {
                chip.classList.add('is-open');
                chip.setAttribute('aria-expanded', 'true');
                chip.querySelector('[data-pg-prelaunch-chip-desc]').hidden = false;
            }
        }));

        document.addEventListener('visibilitychange', () => {
            if (!document.hidden) {
                updateWaitLabel();
            }
        });

        form.addEventListener('submit', async (event) => {
            event.preventDefault();
            errorEl.hidden = true;
            setEmailError(null);
            submitButton.disabled = true;

            try {
                const response = await fetch(form.action, {
                    method: 'POST',
                    headers: { Accept: 'application/json' },
                    body: new FormData(form),
                });

                if (response.status === 422) {
                    const body = await response.json();
                    setEmailError(body?.errors?.email?.[0] ?? null);

                    return;
                }

                if (!response.ok) {
                    throw new Error('prelaunch sign-up failed');
                }

                clearTimers();
                form.hidden = true;
                sent.hidden = false;
            } catch {
                errorEl.hidden = false;
            } finally {
                submitButton.disabled = false;
            }
        });

        const showStill = () => {
            clearTimers();
            still = true;

            if (rechargeEl) {
                rechargeEl.hidden = true;
            }

            closers.forEach((button) => { button.hidden = true; });

            if (hintEl) {
                hintEl.hidden = true;
            }

            setLevel(target);
            markSteps(target);

            if (!sent.hidden) {
                return;
            }

            showStage(false);
            form.hidden = false;
            waitLabelEl.textContent = labels.waitForm ?? '';
            waitFillEl.style.width = '100%';
        };

        const followStillness = () => {
            if (isStill() && !still) {
                showStill();
            } else if (!isStill() && still && sent.hidden) {
                still = false;
                closers.forEach((button) => { button.hidden = false; });

                if (hintEl) {
                    hintEl.hidden = false;
                }

                startReset();
            }
        };

        document.addEventListener('polygon:theme', followStillness);
        moreContrast?.addEventListener?.('change', followStillness);
        narrow?.addEventListener?.('change', followStillness);

        if (isStill()) {
            showStill();

            return;
        }

        startFill();
    });
}

initPrelaunch();
initCookieConsent();
initThemeToggle();
initAccessibilityMenu();
