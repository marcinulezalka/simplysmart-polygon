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

use Illuminate\Config\Repository;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Simplysmart\Polygon\Http\Middleware\RequirePublicSite;
use Simplysmart\Polygon\Zones\ZoneRedirects;

/**
 * Publiczna strona startowa Polygon (`polygon.home`, `public.php`, AccessTier::Public) — animowana błyskawica,
 * funkcje core i formularz zapisu na premierę (Http\Controllers\Prelaunch\SignUpForPrelaunchController). Tylko
 * z publiczną witryną (Http\Middleware\RequirePublicSite, simplysmart.pl); bez niej wejście do strefy — logowanie
 * panelu albo strona startowa zalogowanego konta (Zones\ZoneRedirects::entry()).
 */
final class ShowPrelaunchController
{
    public function __invoke(Repository $config, ZoneRedirects $redirects): View|RedirectResponse
    {
        if (! RequirePublicSite::enabled($config)) {
            return redirect()->to($redirects->entry());
        }

        return view('polygon::prelaunch.show');
    }
}
