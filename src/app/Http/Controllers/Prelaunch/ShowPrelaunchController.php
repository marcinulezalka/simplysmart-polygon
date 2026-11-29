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

namespace Simplysmart\Polygon\Http\Controllers\Prelaunch;

use Illuminate\Contracts\View\View;

/**
 * Publiczna strona startowa Polygon (`polygon.home`, `public.php`, AccessTier::Public) — animowana błyskawica,
 * funkcje core i formularz zapisu na premierę (Http\Controllers\Prelaunch\SignUpForPrelaunchController).
 */
final class ShowPrelaunchController
{
    public function __invoke(): View
    {
        return view('polygon::prelaunch.show');
    }
}
