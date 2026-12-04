/**
 * This file is part of simplysmart/polygon.
 *
 * Copyright (c) 2026 Marcin Ulezalka <marcin.ulezalka@simplysmart.pl>
 *
 * Licensed under the Simplysmart Restricted Source License 1.0.
 * See the LICENSE file distributed with this source code.
 */

/**
 * Edytor treści sformatowanej `<x-polygon::rich-text>`: chowa pole z Markdown, pokazuje pasek i pole edycji, a po każdej
 * zmianie zapisuje treść z powrotem do pola jako Markdown (tylko obsługiwany podzbiór: nagłówki, akapity, pogrubienie,
 * kursywa, listy, cytat, odnośniki, łamanie wiersza). Wklejony HTML jest oczyszczany do tego podzbioru. Pasek działa
 * jak pasek narzędzi WAI-ARIA: jeden przystanek Tab, strzałki, Home i End między przyciskami.
 */
const BLOCKS = new Set(['P', 'DIV', 'H1', 'H2', 'H3', 'H4', 'H5', 'H6', 'UL', 'OL', 'LI', 'BLOCKQUOTE', 'PRE', 'HR']);
const ALLOWED = new Set(['P', 'H2', 'H3', 'UL', 'OL', 'LI', 'STRONG', 'B', 'EM', 'I', 'A', 'BR', 'BLOCKQUOTE']);
const RENAMED = { H1: 'H2', H4: 'H3', H5: 'H3', H6: 'H3', DIV: 'P' };
const TOGGLES = ['bold', 'italic', 'insertUnorderedList', 'insertOrderedList'];

const safeUrl = (url) => /^(https?:\/\/|mailto:|\/(?!\/)|#)/i.test((url ?? '').trim());

const escapeHtml = (text) => text.replace(/[&<>"']/g, (char) => `&#${char.charCodeAt(0)};`);

const escapeInline = (text) => text.replace(/[\\`*_[\]<>]/g, '\\$&');

const wrap = (inner, mark) => {
    const [, before, content, after] = inner.match(/^(\s*)([\s\S]*?)(\s*)$/);

    return content === '' ? inner : `${before}${mark}${content}${mark}${after}`;
};

function inline(node) {
    let out = '';

    for (const child of node.childNodes) {
        if (child.nodeType === Node.TEXT_NODE) {
            out += escapeInline(child.nodeValue.replace(/\s+/g, ' '));
            continue;
        }

        if (child.nodeType !== Node.ELEMENT_NODE || BLOCKS.has(child.tagName)) {
            continue;
        }

        const tag = child.tagName;
        const inner = inline(child);

        if (tag === 'BR') {
            out += '\\\n';
        } else if (tag === 'STRONG' || tag === 'B') {
            out += wrap(inner, '**');
        } else if (tag === 'EM' || tag === 'I') {
            out += wrap(inner, '*');
        } else if (tag === 'CODE') {
            out += `\`${child.textContent.replace(/`/g, '')}\``;
        } else if (tag === 'A' && safeUrl(child.getAttribute('href')) && inner.trim() !== '') {
            out += `[${inner}](${child.getAttribute('href').trim().replace(/[\s()]/g, encodeURIComponent)})`;
        } else {
            out += inner;
        }
    }

    return out;
}

/** Akapit: bez spacji na brzegach wierszy, z ucieczką znaków, które na początku wiersza zmieniłyby go w blok. */
function paragraph(text) {
    return text
        .split('\n')
        .map((line) => line.trim().replace(/^([#>+=-])/, '\\$1').replace(/^(\d+)([.)])/, '$1\\$2'))
        .join('\n')
        .replace(/\\\n$/, '')
        .trim();
}

const indent = (text, prefix) => text.split('\n').map((line, index) => (index === 0 ? line : `${' '.repeat(prefix.length)}${line}`)).join('\n');

function list(element) {
    const ordered = element.tagName === 'OL';
    const items = [];
    let number = 1;

    for (const item of element.children) {
        if (item.tagName !== 'LI') {
            continue;
        }

        const marker = ordered ? `${number++}. ` : '- ';
        const parts = blocks(item);
        items.push(marker + indent(parts.join('\n'), marker));
    }

    return items.join('\n');
}

function block(element) {
    const tag = element.tagName;

    if (tag === 'H1' || tag === 'H2' || tag === 'H3' || tag === 'H4' || tag === 'H5' || tag === 'H6') {
        const text = paragraph(inline(element)).replace(/\\\n/g, ' ');

        return text === '' ? [] : [`${tag === 'H1' || tag === 'H2' ? '##' : '###'} ${text}`];
    }

    if (tag === 'UL' || tag === 'OL') {
        const text = list(element);

        return text === '' ? [] : [text];
    }

    if (tag === 'BLOCKQUOTE') {
        const text = blocks(element).join('\n\n');

        return text === '' ? [] : [text.split('\n').map((line) => (line === '' ? '>' : `> ${line}`)).join('\n')];
    }

    if (tag === 'PRE') {
        return [`\`\`\`\n${element.textContent.replace(/```/g, '')}\n\`\`\``];
    }

    if (tag === 'HR') {
        return ['---'];
    }

    return blocks(element);
}

/** Bloki elementu; tekst i znaczniki wierszowe między blokami tworzą akapit. */
function blocks(parent) {
    const result = [];
    let pending = document.createElement('span');

    const flush = () => {
        const text = paragraph(inline(pending));

        if (text !== '') {
            result.push(text);
        }

        pending = document.createElement('span');
    };

    for (const child of parent.childNodes) {
        if (child.nodeType === Node.ELEMENT_NODE && BLOCKS.has(child.tagName)) {
            flush();
            result.push(...block(child));
        } else {
            pending.append(child.cloneNode(true));
        }
    }

    flush();

    return result;
}

export function toMarkdown(root) {
    return blocks(root).join('\n\n');
}

/** Wklejony HTML zawężony do obsługiwanych znaczników, bez atrybutów (poza bezpiecznym `href` odnośnika). */
export function cleanHtml(html) {
    const template = document.createElement('template');
    template.innerHTML = html;

    const clean = (node) => {
        for (const child of [...node.childNodes]) {
            if (child.nodeType === Node.TEXT_NODE) {
                continue;
            }

            if (child.nodeType !== Node.ELEMENT_NODE || ['SCRIPT', 'STYLE', 'TEMPLATE', 'META', 'LINK', 'TITLE'].includes(child.tagName)) {
                child.remove();
                continue;
            }

            clean(child);
            const tag = RENAMED[child.tagName] ?? child.tagName;

            if (!ALLOWED.has(tag)) {
                child.replaceWith(...child.childNodes);
                continue;
            }

            const replacement = document.createElement(tag);
            const href = child.getAttribute('href');

            if (tag === 'A') {
                if (!safeUrl(href)) {
                    child.replaceWith(...child.childNodes);
                    continue;
                }

                replacement.setAttribute('href', href.trim());
            }

            replacement.append(...child.childNodes);
            child.replaceWith(replacement);
        }
    };

    clean(template.content);

    return template.innerHTML;
}

function initRichText(root) {
    const source = root.querySelector('.pg-rich-text__source');
    const editor = root.querySelector('.pg-rich-text__editor');
    const toolbar = root.querySelector('.pg-rich-text__toolbar');
    const label = root.querySelector('.pg-rich-text__label');

    if (!source || !editor || !toolbar) {
        return;
    }

    const disabled = source.matches(':disabled');
    editor.setAttribute('role', 'textbox');
    editor.setAttribute('aria-multiline', 'true');
    editor.setAttribute('aria-labelledby', label?.id ?? '');

    if (source.hasAttribute('aria-describedby')) {
        editor.setAttribute('aria-describedby', source.getAttribute('aria-describedby'));
    }

    if (disabled) {
        editor.setAttribute('aria-readonly', 'true');
    } else {
        editor.contentEditable = 'true';
        editor.tabIndex = 0;
        toolbar.hidden = false;
    }

    editor.hidden = false;
    source.hidden = true;
    root.classList.add('is-enhanced');
    label?.addEventListener('click', (event) => {
        event.preventDefault();
        editor.focus();
    });

    if (disabled) {
        return;
    }

    const buttons = [...toolbar.querySelectorAll('button')];
    buttons[0].tabIndex = 0;
    const sync = () => {
        source.value = toMarkdown(editor);
    };
    const run = (command, value = null) => {
        editor.focus();
        document.execCommand(command, false, value);
        sync();
        update();
    };
    const currentBlock = () => {
        const node = document.getSelection()?.anchorNode;
        const element = node?.nodeType === Node.ELEMENT_NODE ? node : node?.parentElement;

        return element && editor.contains(element) ? element.closest('h1, h2, h3, h4, h5, h6, blockquote, p, li') : null;
    };
    const update = () => {
        const selection = document.getSelection();

        if (!selection || !editor.contains(selection.anchorNode)) {
            return;
        }

        const block = currentBlock();
        const quoted = Boolean(block?.closest('blockquote'));

        for (const button of buttons) {
            if (button.dataset.block) {
                const tag = block?.tagName.toLowerCase();
                const pressed = button.dataset.block === 'blockquote' ? quoted : button.dataset.block === (tag === 'li' || tag === 'blockquote' ? null : (tag ?? 'p'));
                button.setAttribute('aria-pressed', String(pressed));
            } else if (TOGGLES.includes(button.dataset.command)) {
                button.setAttribute('aria-pressed', String(document.queryCommandState(button.dataset.command)));
            }
        }
    };
    const link = () => {
        const selection = document.getSelection();
        const range = selection && selection.rangeCount > 0 ? selection.getRangeAt(0).cloneRange() : null;
        const url = window.prompt(root.dataset.linkPrompt, 'https://');

        if (url === null || url.trim() === '' || url.trim() === 'https://') {
            return;
        }

        if (!safeUrl(url)) {
            window.alert(root.dataset.linkInvalid);

            return;
        }

        editor.focus();

        if (range) {
            selection.removeAllRanges();
            selection.addRange(range);
        }

        if (!range || range.collapsed) {
            run('insertHTML', `<a href="${escapeHtml(url.trim())}">${escapeHtml(url.trim())}</a>`);
        } else {
            run('createLink', url.trim());
        }
    };

    document.execCommand('defaultParagraphSeparator', false, 'p');
    editor.addEventListener('input', sync);
    editor.addEventListener('keyup', update);
    editor.addEventListener('mouseup', update);
    editor.addEventListener('focus', update);
    editor.addEventListener('keydown', (event) => {
        if ((event.ctrlKey || event.metaKey) && event.key.toLowerCase() === 'k') {
            event.preventDefault();
            link();
        }
    });
    editor.addEventListener('paste', (event) => {
        const html = event.clipboardData?.getData('text/html');
        const text = event.clipboardData?.getData('text/plain') ?? '';
        event.preventDefault();

        if (html) {
            run('insertHTML', cleanHtml(html));
        } else {
            run('insertText', text);
        }
    });
    editor.addEventListener('drop', (event) => event.preventDefault());
    source.form?.addEventListener('submit', sync);

    toolbar.addEventListener('mousedown', (event) => {
        if (event.target.closest('button')) {
            event.preventDefault();
        }
    });
    toolbar.addEventListener('click', (event) => {
        const button = event.target.closest('button');

        if (!button) {
            return;
        }

        if (button.dataset.action === 'link') {
            link();
        } else if (button.dataset.block === 'blockquote') {
            run('formatBlock', button.getAttribute('aria-pressed') === 'true' ? 'p' : 'blockquote');
        } else if (button.dataset.block) {
            run('formatBlock', button.dataset.block);
        } else if (button.dataset.command) {
            run(button.dataset.command);
        }
    });
    toolbar.addEventListener('keydown', (event) => {
        const index = buttons.indexOf(document.activeElement);
        const next = { ArrowRight: index + 1, ArrowLeft: index - 1, Home: 0, End: buttons.length - 1 }[event.key];

        if (index < 0 || next === undefined) {
            return;
        }

        event.preventDefault();
        const target = buttons[(next + buttons.length) % buttons.length];
        buttons.forEach((button) => {
            button.tabIndex = button === target ? 0 : -1;
        });
        target.focus();
    });
}

export function initRichTexts(scope = document) {
    scope.querySelectorAll('[data-pg-rich-text]').forEach(initRichText);
}

initRichTexts();
