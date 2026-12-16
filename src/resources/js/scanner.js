/**
 * This file is part of simplysmart/polygon.
 *
 * Copyright (c) 2026 Marcin Ulezalka <marcin.ulezalka@simplysmart.pl>
 *
 * Licensed under the Simplysmart Restricted Source License 1.0.
 * See the LICENSE file distributed with this source code.
 */

/**
 * Skaner dokumentów kamerą stacji (docs/strefy.md → „Skaner dokumentów”, komponent `<x-polygon::scanner>`). Przycisk
 * „Kamera” (`[data-pg-scanner-open]`) chowa się i w tym samym miejscu pokazuje podgląd zatwierdzonej kamery
 * (`deviceId` z listy `[data-pg-scanner-camera]`), kadrowany do proporcji kartki A4 (jak wizjer aparatu w telefonie),
 * w najwyższej rozdzielczości, na jaką kamera pozwala; opcjonalny `data-swap` (selektor CSS) chowa na ten czas
 * wskazany element strefy (np. jej własną strefę upuszczania plików) i przywraca go po zamknięciu. „Zrób zdjęcie
 * strony” dodaje klatkę — przyciętą do tych samych proporcji — jako JPEG do listy stron (miniatury z obrotem o 90°
 * i usuwaniem, najwyżej `data-max-pages`), „Zapisz PDF” wysyła strony (`pages[]`, `name`) pod `data-url` i dostaje
 * PDF. Z korzenia idzie wtedy anulowalne zdarzenie `pg-scanner:pdf` (`detail.file` — File `<name>.pdf`); bez
 * anulowania plik się pobiera. „Plik” (`[data-pg-scanner-close]`) zatrzymuje kamerę i wraca do widoku sprzed
 * otwarcia; zapisane strony znikają po udanym zapisie (ono też wraca do tego widoku). Z `data-qr` (przeglądarki ze
 * Shape Detection API — `BarcodeDetector`, inaczej nic) kadr kamery jest co pół sekundy sprawdzany pod kątem kodu QR;
 * pierwszy odczytany kod podmienia `data-name` (więc i nazwę zapisywanego PDF) aż do zamknięcia kamery, kiedy wraca
 * nazwa sprzed otwarcia i odczyt zaczyna się od nowa.
 *
 * @param {{ root?: string }} [options]
 */
export function initScanner(options = {}) {
    const { root: rootSelector = '[data-pg-scanner]' } = options;
    const JPEG = 'image/jpeg';
    const QUALITY = 0.9;
    const PAGE_RATIO = 210 / 297; // kartka A4 w pionie (szerokość / wysokość), jak wizjer skanera w telefonie
    const PDF_EVENT = 'pg-scanner:pdf';
    const QR_INTERVAL_MS = 500;
    const QR_NAME_MAX_LENGTH = 100;
    const QR_NAME_UNSAFE = /[^\p{L}\p{N}_ .-]+/gu;

    const qrName = (value) => value
        .replace(QR_NAME_UNSAFE, '-')
        .trim()
        .replace(/^[.-]+|[.-]+$/g, '')
        .slice(0, QR_NAME_MAX_LENGTH);

    const text = (root, key, replacements = {}) => Object.entries(replacements).reduce(
        (value, [name, replacement]) => value.replaceAll(`:${name}`, String(replacement)),
        root.dataset[key] ?? '',
    );

    const canvasBlob = (canvas) => new Promise((resolve, reject) => {
        canvas.toBlob((blob) => (blob ? resolve(blob) : reject(new Error('toBlob'))), JPEG, QUALITY);
    });

    const rotated = async (blob) => {
        const image = await createImageBitmap(blob);
        const canvas = document.createElement('canvas');
        canvas.width = image.height;
        canvas.height = image.width;
        const context = canvas.getContext('2d');
        context.translate(canvas.width / 2, canvas.height / 2);
        context.rotate(Math.PI / 2);
        context.drawImage(image, -image.width / 2, -image.height / 2);
        image.close();

        return canvasBlob(canvas);
    };

    document.querySelectorAll(rootSelector).forEach((root) => {
        const open = root.querySelector('[data-pg-scanner-open]');
        const view = root.querySelector('[data-pg-scanner-view]');
        const video = root.querySelector('[data-pg-scanner-video]');
        const camera = root.querySelector('[data-pg-scanner-camera]');
        const status = root.querySelector('[data-pg-scanner-status]');
        const list = root.querySelector('[data-pg-scanner-pages]');
        const count = root.querySelector('[data-pg-scanner-count]');
        const snap = root.querySelector('[data-pg-scanner-snap]');
        const save = root.querySelector('[data-pg-scanner-save]');
        const swap = root.dataset.swap ? document.querySelector(root.dataset.swap) : null;

        if (!open || !view || !(video instanceof HTMLVideoElement) || !list || !snap || !save) {
            return;
        }

        const maxPages = Number(root.dataset.maxPages ?? 0);
        const defaultName = root.dataset.name ?? '';
        let qrDetector = null;

        if (root.dataset.qr === 'true' && typeof window.BarcodeDetector === 'function') {
            try {
                qrDetector = new window.BarcodeDetector({ formats: ['qr_code'] });
            } catch {
                qrDetector = null;
            }
        }

        /** @type {{ blob: Blob, url: string }[]} */
        let pages = [];
        let stream = null;
        let busy = false;
        let qrFound = false;
        let qrTimer = null;

        const say = (message) => {
            if (status) {
                status.textContent = message;
            }
        };

        const stop = () => {
            stream?.getTracks().forEach((track) => track.stop());
            stream = null;
            video.srcObject = null;

            if (qrTimer) {
                clearInterval(qrTimer);
                qrTimer = null;
            }
        };

        const close = () => {
            stop();
            view.hidden = true;
            open.hidden = false;
            swap?.removeAttribute('hidden');

            if (qrDetector) {
                qrFound = false;
                root.dataset.name = defaultName;
            }
        };

        const scanQr = async () => {
            if (!qrDetector || qrFound || !stream || video.readyState < 2) {
                return;
            }

            try {
                const [code] = await qrDetector.detect(video);
                const name = typeof code?.rawValue === 'string' ? qrName(code.rawValue) : '';

                if (name !== '') {
                    qrFound = true;
                    root.dataset.name = name;
                    say(text(root, 'textQrFound', { name }));

                    if (qrTimer) {
                        clearInterval(qrTimer);
                        qrTimer = null;
                    }
                }
            } catch {
                // Klatka bez odczytywalnego kodu albo chwilowa awaria detektora — spróbujemy przy następnej próbce.
            }
        };

        const render = () => {
            pages.forEach((page) => {
                if (!page.url) {
                    page.url = URL.createObjectURL(page.blob);
                }
            });
            list.replaceChildren(...pages.map((page, index) => {
                const number = index + 1;
                const item = document.createElement('li');
                item.className = 'pg-scanner__page';
                const image = document.createElement('img');
                image.src = page.url;
                image.alt = text(root, 'textPage', { number });
                const rotate = document.createElement('button');
                rotate.type = 'button';
                rotate.className = 'pg-scanner__page-rotate';
                rotate.textContent = '⟳';
                rotate.setAttribute('aria-label', text(root, 'textRotate', { number }));
                rotate.addEventListener('click', async () => {
                    const blob = await rotated(page.blob);
                    URL.revokeObjectURL(page.url);
                    pages[index] = { blob, url: '' };
                    render();
                });
                const remove = document.createElement('button');
                remove.type = 'button';
                remove.className = 'pg-scanner__page-remove';
                remove.textContent = '×';
                remove.setAttribute('aria-label', text(root, 'textRemove', { number }));
                remove.addEventListener('click', () => {
                    URL.revokeObjectURL(page.url);
                    pages.splice(index, 1);
                    render();
                });
                item.append(image, rotate, remove);

                return item;
            }));
            list.setAttribute('aria-label', text(root, 'textPages', { count: pages.length }));
            if (count) {
                count.textContent = String(pages.length);
            }
            save.disabled = busy || pages.length === 0;
            snap.disabled = busy || stream === null || (maxPages > 0 && pages.length >= maxPages);
        };

        const clear = () => {
            pages.forEach((page) => URL.revokeObjectURL(page.url));
            pages = [];
            render();
        };

        const start = async () => {
            stop();
            say(text(root, 'textStarting'));
            render();
            const deviceId = camera instanceof HTMLSelectElement ? camera.value : '';

            try {
                stream = await navigator.mediaDevices.getUserMedia({
                    video: {
                        deviceId: { exact: deviceId },
                        aspectRatio: { ideal: PAGE_RATIO },
                        width: { ideal: Math.round(1920 * PAGE_RATIO) },
                        height: { ideal: 1920 },
                    },
                    audio: false,
                });
                video.srcObject = stream;
                say('');

                if (qrDetector && !qrFound) {
                    qrTimer = setInterval(() => {
                        void scanQr();
                    }, QR_INTERVAL_MS);
                }
            } catch (error) {
                const name = error instanceof DOMException ? error.name : '';
                say(text(root, name === 'NotAllowedError' ? 'textDenied' : (['NotFoundError', 'OverconstrainedError'].includes(name) ? 'textCameraMissing' : 'textCameraFailed')));
            }

            render();
        };

        const capture = async () => {
            if (!stream || !video.videoWidth || (maxPages > 0 && pages.length >= maxPages)) {
                say(text(root, 'textMaxPages'));

                return;
            }

            const frameWidth = video.videoWidth;
            const frameHeight = video.videoHeight;
            const cropWidth = frameWidth / frameHeight > PAGE_RATIO ? Math.round(frameHeight * PAGE_RATIO) : frameWidth;
            const cropHeight = cropWidth === frameWidth ? Math.round(frameWidth / PAGE_RATIO) : frameHeight;
            const cropX = Math.round((frameWidth - cropWidth) / 2);
            const cropY = Math.round((frameHeight - cropHeight) / 2);

            const canvas = document.createElement('canvas');
            canvas.width = cropWidth;
            canvas.height = cropHeight;
            canvas.getContext('2d').drawImage(video, cropX, cropY, cropWidth, cropHeight, 0, 0, cropWidth, cropHeight);
            pages.push({ blob: await canvasBlob(canvas), url: '' });
            say('');
            render();
        };

        const submit = async () => {
            if (busy || pages.length === 0) {
                return;
            }

            busy = true;
            say(text(root, 'textSaving'));
            render();
            const name = root.dataset.name ?? '';
            const body = new FormData();
            body.append('name', name);
            pages.forEach((page, index) => body.append('pages[]', page.blob, `${index + 1}.jpg`));

            try {
                const response = await fetch(root.dataset.url ?? '', {
                    method: 'POST',
                    headers: { 'X-CSRF-TOKEN': root.dataset.token ?? '', Accept: 'application/pdf' },
                    body,
                    credentials: 'same-origin',
                });

                if (!response.ok) {
                    throw new Error(String(response.status));
                }

                const file = new File([await response.blob()], `${name}.pdf`, { type: 'application/pdf' });
                const event = new CustomEvent(PDF_EVENT, { bubbles: true, cancelable: true, detail: { file } });

                if (root.dispatchEvent(event)) {
                    const url = URL.createObjectURL(file);
                    const link = document.createElement('a');
                    link.href = url;
                    link.download = file.name;
                    link.click();
                    setTimeout(() => URL.revokeObjectURL(url), 0);
                }

                clear();
                say(text(root, 'textSaved'));
                close();
            } catch {
                say(text(root, 'textSaveFailed'));
            } finally {
                busy = false;
                render();
            }
        };

        open.addEventListener('click', () => {
            view.hidden = false;
            open.hidden = true;
            swap?.setAttribute('hidden', '');
            void start();
        });
        root.querySelector('[data-pg-scanner-close]')?.addEventListener('click', close);
        camera?.addEventListener('change', () => {
            void start();
        });
        snap.addEventListener('click', () => {
            void capture();
        });
        save.addEventListener('click', () => {
            void submit();
        });
    });
}
