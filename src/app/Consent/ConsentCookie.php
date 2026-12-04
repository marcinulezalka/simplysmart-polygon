<?php

declare(strict_types=1);

/**
 * This file is part of simplysmart/polygon.
 *
 * Copyright (c) 2026 Marcin Ulezalka <marcin.ulezalka@simplysmart.pl>
 *
 * Licensed under the Simplysmart Restricted Source License 1.0.
 * See the LICENSE file distributed with this source code.
 */

namespace Simplysmart\Polygon\Consent;

/**
 * Ciasteczko z wyborem zgód (zapisywane przez resources/js/cookie-consent.js, bez szyfrowania — czyta je tylko skrypt):
 * JSON `{"v": WERSJA, "id": UUID, "at": data ISO, "necessary": true, "analytics": bool, "marketing": bool}`; `id` to
 * losowy identyfikator zgody w rejestrze (ConsentRegistry). Zmiana `VERSION` (np. po dodaniu kategorii albo narzędzia)
 * unieważnia dotychczasowe wybory i ponownie pokazuje pasek zgody.
 */
final class ConsentCookie
{
    public const string NAME = 'polygon_consent';

    public const int VERSION = 1;

    /** Ważność wyboru — po tym czasie pasek pyta ponownie (zalecenie organów ochrony danych: najwyżej 12 miesięcy). */
    public const int LIFETIME_DAYS = 180;
}
