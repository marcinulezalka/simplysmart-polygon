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

use Carbon\CarbonImmutable;
use Simplysmart\Polygon\Enums\ConsentDecision;
use Simplysmart\Polygon\Models\CookieConsent;

/**
 * Rejestr zgód na cookies (rozliczalność zgody, RODO art. 7 ust. 1): zapisuje decyzję przeglądarki — losowy
 * identyfikator UUID z ciasteczka ConsentCookie, wersję zgody, decyzję i kategorie (niezbędne zawsze) — bez IP i danych
 * osobowych. Zły identyfikator albo nieaktualna wersja są odrzucane.
 */
final readonly class ConsentRegistry
{
    private const string UUID_PATTERN = '/^[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}$/';

    /**
     * @param list<ConsentCategory> $categories Kategorie, na które przeglądarka się zgodziła.
     *
     * @throws ConsentRejected Gdy identyfikator nie jest UUID albo wersja nie jest bieżąca.
     */
    public function record(string $consentId, int $version, ConsentDecision $decision, array $categories): CookieConsent
    {
        if (preg_match(self::UUID_PATTERN, $consentId) !== 1 || $version !== ConsentCookie::VERSION) {
            throw ConsentRejected::because('the consent has an invalid identifier or a stale version.');
        }

        $values = [];

        foreach (ConsentCategory::cases() as $category) {
            if ($category->isRequired() || in_array($category, $categories, true)) {
                $values[] = $category->value;
            }
        }

        $consent = new CookieConsent();
        $consent->forceFill([
            CookieConsent::RECORDED_AT => CarbonImmutable::now(),
            CookieConsent::CONSENT_ID => $consentId,
            CookieConsent::VERSION => $version,
            CookieConsent::DECISION => $decision,
            CookieConsent::CATEGORIES => $values,
        ])->save();

        return $consent;
    }
}
