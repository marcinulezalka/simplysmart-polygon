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

namespace Simplysmart\Polygon\Mail\Imap;

use RuntimeException;

/**
 * Skrzynka IMAP niedostępna: host niepubliczny, brak szyfrowania, logowanie, katalog albo błąd serwera. Komunikat
 * nadaje się do pokazania i zapisania (`last_error`) — nigdy nie zawiera treści wiadomości.
 */
final class ImapUnavailable extends RuntimeException {}
