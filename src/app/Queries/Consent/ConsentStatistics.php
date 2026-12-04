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

namespace Simplysmart\Polygon\Queries\Consent;

use Carbon\CarbonImmutable;
use Illuminate\Pagination\LengthAwarePaginator;
use Simplysmart\Polygon\Consent\ConsentCategory;
use Simplysmart\Polygon\Enums\ConsentDecision;
use Simplysmart\Polygon\Models\CookieConsent;

/**
 * Rejestr zgód na cookies dla panelu: liczba zgód według decyzji i według kategorii z ostatnich dni oraz wpisy od
 * najnowszych (z filtrem identyfikatora zgody — odpowiedź na pytanie osoby o jej zgodę).
 */
final class ConsentStatistics
{
    /**
     * @return array<string, int> Decyzja → liczba zgód z ostatnich `$days` dni (każda decyzja, także 0).
     */
    public function decisions(int $days): array
    {
        $counts = array_fill_keys(array_map(static fn(ConsentDecision $decision): string => $decision->value, ConsentDecision::cases()), 0);
        $query = CookieConsent::query()->toBase();
        $query->where(CookieConsent::RECORDED_AT, '>=', CarbonImmutable::now()->subDays($days));
        $query->selectRaw(CookieConsent::DECISION . ' as decision, count(*) as total')->groupBy(CookieConsent::DECISION);

        foreach ($query->get() as $row) {
            $vars = get_object_vars($row);
            $decision = $vars['decision'] ?? null;
            $total = $vars['total'] ?? null;

            if (is_string($decision) && isset($counts[$decision]) && is_numeric($total)) {
                $counts[$decision] = (int) $total;
            }
        }

        return $counts;
    }

    /**
     * @return array<string, int> Kategoria → liczba zgód z ostatnich `$days` dni, które ją obejmują.
     */
    public function categories(int $days): array
    {
        $counts = array_fill_keys(array_map(static fn(ConsentCategory $category): string => $category->value, ConsentCategory::cases()), 0);
        $query = CookieConsent::query();
        $query->where(CookieConsent::RECORDED_AT, '>=', CarbonImmutable::now()->subDays($days));

        foreach ($query->pluck(CookieConsent::CATEGORIES) as $categories) {
            foreach (is_array($categories) ? $categories : [] as $category) {
                if (is_string($category) && isset($counts[$category])) {
                    $counts[$category]++;
                }
            }
        }

        return $counts;
    }

    /**
     * @return LengthAwarePaginator<int, CookieConsent>
     */
    public function page(string $consentId, int $perPage): LengthAwarePaginator
    {
        $query = CookieConsent::query();

        if ($consentId !== '') {
            $query->where(CookieConsent::CONSENT_ID, strtolower($consentId));
        }

        $query->orderByDesc(CookieConsent::RECORDED_AT)->orderByDesc('id');

        return $query->paginate($perPage)->withQueryString();
    }
}
