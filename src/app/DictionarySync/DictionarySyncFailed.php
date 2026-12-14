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

namespace Simplysmart\Polygon\DictionarySync;

use RuntimeException;

/**
 * Przebieg synchronizacji nie mógł się wykonać (np. słownik nie jest synchronizowany wspólnym silnikiem); komunikat
 * trafia do przebiegu i prośby.
 */
final class DictionarySyncFailed extends RuntimeException {}
