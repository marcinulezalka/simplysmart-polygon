/**
 * This file is part of simplysmart/polygon.
 *
 * Copyright (c) 2026 Marcin Ulezalka <marcin.ulezalka@simplysmart.pl>
 *
 * Licensed under the Simplysmart Restricted Source License 1.0.
 * See the LICENSE file distributed with this source code.
 */

/** Przykłady Preview polygonu (dokument ramki): zachowanie pływającego panelu, klawiatury PIN-u, edytora treści i nawigacji z ikon. */
import { initFloatingPanel } from './floating-panel.js';
import { initPinpad } from './pinpad.js';
import './rich-text.js';
import { initSidebarNavIcon } from './sidebar-nav-icon.js';

initFloatingPanel();
initPinpad();
initSidebarNavIcon();
