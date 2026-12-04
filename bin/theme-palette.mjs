#!/usr/bin/env node
/**
 * This file is part of simplysmart/polygon.
 *
 * Copyright (c) 2026 Marcin Ulezalka <marcin.ulezalka@simplysmart.pl>
 *
 * Licensed under the Simplysmart Restricted Source License 1.0.
 * See the LICENSE file distributed with this source code.
 */

/**
 * Paleta Material Design 3 strefy `polygon` (docs/assety.md → „Motyw Material Design”): liczy role kolorów M3 narzędziem
 * Google `@material/material-color-utilities` (schemat tonal spot z koloru źródłowego marki) i wpisuje wartości do arkuszy
 * src/resources/scss/polygon/{theme,wcag/theme,wcag-contrast/theme}.scss. Tryby: jasny i ciemny — kontrast standardowy,
 * `wcag` — jasny o średnim kontraście, `wcag-contrast` — ciemny o wysokim kontraście. Kolory sukcesu, ostrzeżenia
 * i informacji to kolory własne M3 zharmonizowane z kolorem źródłowym. Wartości w arkuszach są stałe (czyta je
 * Theme\ThemeTokens), więc skrypt uruchamia się tylko przy zmianie koloru marki, a kontrast sprawdza tests/Theme.
 *
 * Użycie (z katalogu, w którym `npm install @material/material-color-utilities@0.3.0` — 0.4.0 ma importy bez rozszerzeń,
 * których Node nie wczyta):
 *   node <polygon>/bin/theme-palette.mjs [#0f766e]
 */
import { existsSync, readFileSync, writeFileSync } from 'node:fs';
import { dirname, join } from 'node:path';
import { fileURLToPath, pathToFileURL } from 'node:url';

const ROOT = join(dirname(fileURLToPath(import.meta.url)), '..', 'src', 'resources', 'scss', 'polygon');
const LIBRARY = join(process.cwd(), 'node_modules', '@material', 'material-color-utilities', 'index.js');

if (!existsSync(LIBRARY)) {
    console.error('Brak node_modules/@material/material-color-utilities w bieżącym katalogu — uruchom npm install.');
    process.exit(1);
}

const { Blend, Hct, MaterialDynamicColors: Colors, SchemeTonalSpot, argbFromHex, hexFromArgb } = await import(pathToFileURL(LIBRARY).href);

const source = argbFromHex(process.argv[2] ?? '#0f766e');
const CUSTOM = { success: '#2e7d32', warning: '#b58100', info: '#3366cc' };

const MODES = [
    { mixin: 'light', file: 'theme.scss', dark: false, contrast: 0, focus: 'primary', edge: null },
    { mixin: 'dark', file: 'theme.scss', dark: true, contrast: 0, focus: 'primary', edge: null },
    { mixin: 'wcag', file: 'wcag/theme.scss', dark: false, contrast: 0.5, focus: 'info', edge: 'outline' },
    { mixin: 'wcag-contrast', file: 'wcag-contrast/theme.scss', dark: true, contrast: 1, focus: 'warning', edge: 'outline' },
];

const ROLES = {
    primary: Colors.primary, 'on-primary': Colors.onPrimary, 'primary-container': Colors.primaryContainer, 'on-primary-container': Colors.onPrimaryContainer,
    secondary: Colors.secondary, 'on-secondary': Colors.onSecondary, 'secondary-container': Colors.secondaryContainer, 'on-secondary-container': Colors.onSecondaryContainer,
    tertiary: Colors.tertiary, 'on-tertiary': Colors.onTertiary, 'tertiary-container': Colors.tertiaryContainer, 'on-tertiary-container': Colors.onTertiaryContainer,
    error: Colors.error, 'on-error': Colors.onError, 'error-container': Colors.errorContainer, 'on-error-container': Colors.onErrorContainer,
    surface: Colors.surface, 'surface-dim': Colors.surfaceDim, 'surface-bright': Colors.surfaceBright,
    'surface-container-lowest': Colors.surfaceContainerLowest, 'surface-container-low': Colors.surfaceContainerLow, 'surface-container': Colors.surfaceContainer,
    'surface-container-high': Colors.surfaceContainerHigh, 'surface-container-highest': Colors.surfaceContainerHighest,
    'on-surface': Colors.onSurface, 'on-surface-variant': Colors.onSurfaceVariant, outline: Colors.outline, 'outline-variant': Colors.outlineVariant,
    'inverse-surface': Colors.inverseSurface, 'inverse-on-surface': Colors.inverseOnSurface, 'inverse-primary': Colors.inversePrimary,
    scrim: Colors.scrim, shadow: Colors.shadow,
};

/** Role trybu: schemat M3 z koloru źródłowego i kolory własne jako role `primary` schematów z ich zharmonizowanych odcieni. */
function palette(mode) {
    const scheme = new SchemeTonalSpot(Hct.fromInt(source), mode.dark, mode.contrast);
    const colors = Object.fromEntries(Object.entries(ROLES).map(([name, role]) => [name, hexFromArgb(role.getArgb(scheme))]));

    for (const [name, hex] of Object.entries(CUSTOM)) {
        const custom = new SchemeTonalSpot(Hct.fromInt(Blend.harmonize(argbFromHex(hex), source)), mode.dark, mode.contrast);
        colors[name] = hexFromArgb(Colors.primary.getArgb(custom));
        colors[`on-${name}`] = hexFromArgb(Colors.onPrimary.getArgb(custom));
        colors[`${name}-container`] = hexFromArgb(Colors.primaryContainer.getArgb(custom));
        colors[`on-${name}-container`] = hexFromArgb(Colors.onPrimaryContainer.getArgb(custom));
    }

    colors['focus-ring'] = colors[mode.focus];

    return colors;
}

/** Podmienia wartość tokenu w bloku mixinu (inne mixiny i reguły pliku zostają). */
function write(mode, colors) {
    const path = join(ROOT, mode.file);
    const sheet = readFileSync(path, 'utf8');
    const block = new RegExp(`(@mixin ${mode.mixin} \\{)([^{}]*)(\\})`);
    const updated = sheet.replace(block, (match, open, body, close) => {
        let next = body;
        const set = (token, value) => {
            const pattern = new RegExp(`(\\n\\s*${token}:\\s*)[^;]+;`);

            if (!pattern.test(next)) {
                throw new Error(`Brak tokenu ${token} w mixinie ${mode.mixin} (${mode.file}).`);
            }

            next = next.replace(pattern, `$1${value};`);
        };

        for (const [name, value] of Object.entries(colors)) {
            set(`--md-sys-color-${name}`, value);
        }

        set('--md-sys-elevation-edge', mode.edge === null ? 'transparent' : colors[mode.edge]);
        set('--md-sys-backdrop', mode.edge === null
            ? `radial-gradient(60% 50% at 100% 0%, ${colors['primary-container']} 0%, transparent 70%), radial-gradient(50% 45% at 0% 100%, ${colors['tertiary-container']} 0%, transparent 70%), ${colors.surface}`
            : colors.surface);

        return open + next + close;
    });

    writeFileSync(path, updated);
}

for (const mode of MODES) {
    write(mode, palette(mode));
    console.log(`${mode.mixin}: zapisano (${mode.file})`);
}
