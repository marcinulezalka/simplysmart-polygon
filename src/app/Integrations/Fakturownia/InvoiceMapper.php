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

namespace Simplysmart\Polygon\Integrations\Fakturownia;

use Simplysmart\Polygon\Enums\InvoiceKind;
use Simplysmart\Polygon\Models\Invoice;
use Simplysmart\Polygon\Models\InvoiceItem;

/**
 * Faktura polygon jako obiekt `invoice` API Fakturowni: rodzaj, daty, forma i termin płatności, waluta, migawka
 * sprzedawcy i nabywcy, `client_id` (klient powiązany z kontrahentem), `department_id` (dział konta, gdy ustawiony),
 * pozycje z ceną netto (albo brutto przy fakturze od brutto — `calculating_strategy` z `keep_gross`) i stawką w formacie
 * TaxRateCode; korekta (`kind` `correction`) wskazuje fakturę korygowaną (`invoice_id`, `from_invoice_id`) z pozycjami
 * różnicy i treścią przed i po korekcie. `number` jest pusty — numer nadaje Fakturownia. `oid` to token
 * faktury, a `oid_unique` każe Fakturowni odrzucić drugą fakturę z tym samym `oid` (ponowiona wysyłka nie dubluje).
 * Odpowiedź czyta externalId(), externalToken(), number() i url().
 */
final class InvoiceMapper
{
    /**
     * @return array<string, mixed>
     */
    public static function toPayload(Invoice $invoice, ?string $clientId, ?string $departmentId): array
    {
        return array_filter([
            'kind' => $invoice->kind->value,
            'number' => null,
            'issue_date' => $invoice->issue_date->toDateString(),
            'sell_date' => $invoice->sell_date->toDateString(),
            'payment_to' => $invoice->payment_due?->toDateString(),
            'payment_type' => $invoice->payment_method->value,
            'currency' => $invoice->currency_code,
            'lang' => 'pl',
            'oid' => $invoice->token,
            'oid_unique' => 'yes',
            'client_id' => $clientId === null ? null : (int) $clientId,
            'department_id' => $departmentId === null ? null : (int) $departmentId,
            'seller_name' => $invoice->seller_name,
            'seller_tax_no' => $invoice->seller_nip,
            'seller_street' => $invoice->seller_street,
            'seller_post_code' => $invoice->seller_postal_code,
            'seller_city' => $invoice->seller_city,
            'seller_country' => $invoice->seller_country_code,
            'buyer_name' => $invoice->buyer_name,
            'buyer_tax_no' => $invoice->buyer_nip,
            'buyer_street' => $invoice->buyer_street,
            'buyer_post_code' => $invoice->buyer_postal_code,
            'buyer_city' => $invoice->buyer_city,
            'buyer_country' => $invoice->buyer_country_code,
            'description' => $invoice->notes,
            'calculating_strategy' => $invoice->prices_gross ? ['position' => 'keep_gross', 'sum' => 'sum', 'invoice_form_price_kind' => 'gross'] : null,
            'invoice_id' => $invoice->kind === InvoiceKind::Correction ? self::correctedId($invoice) : null,
            'from_invoice_id' => $invoice->kind === InvoiceKind::Correction ? self::correctedId($invoice) : null,
            'correction_reason' => $invoice->kind === InvoiceKind::Correction ? $invoice->correction_reason : null,
            'positions' => $invoice->items->map(static fn(InvoiceItem $item): array => $invoice->kind === InvoiceKind::Correction
                ? self::correctionPosition($item)
                : self::position($item, $invoice->prices_gross))->values()->all(),
        ], static fn(mixed $value, string $key): bool => $value !== null || $key === 'number', ARRAY_FILTER_USE_BOTH);
    }

    /**
     * Pozycja faktury: od netto (cena i wartość netto, wartość brutto) albo od brutto (cena i wartość brutto — netto
     * wylicza Fakturownia).
     *
     * @return array<string, mixed>
     */
    private static function position(InvoiceItem $item, bool $gross): array
    {
        return array_filter([
            'name' => $item->name,
            'quantity' => (float) $item->quantity,
            'quantity_unit' => $item->unit,
            'price_net' => $gross ? null : (float) $item->unit_price_net,
            'price_gross' => $gross && $item->unit_price_gross !== null ? (float) $item->unit_price_gross : null,
            'total_price_net' => $gross ? null : (float) $item->net,
            'total_price_gross' => (float) $item->gross,
            'tax' => TaxRateCode::of($item->tax, $item->tax_percent),
        ], static fn(mixed $value): bool => $value !== null);
    }

    /**
     * Pozycja korekty: różnica (ujemna ilość i wartość brutto) z treścią przed korektą (stan pozycji korygowanej po
     * wcześniejszych korektach) i po niej (stan przed + różnica).
     *
     * @return array<string, mixed>
     */
    private static function correctionPosition(InvoiceItem $item): array
    {
        $tax = TaxRateCode::of($item->tax, $item->tax_percent);
        $beforeQuantity = (float) ($item->before_quantity ?? -(float) $item->quantity);
        $beforeGross = (float) ($item->before_gross ?? -(float) $item->gross);

        return [
            'name' => $item->name,
            'quantity' => (float) $item->quantity,
            'total_price_gross' => (float) $item->gross,
            'tax' => $tax,
            'kind' => 'correction',
            'correction_before_attributes' => ['name' => $item->name, 'quantity' => $beforeQuantity, 'total_price_gross' => $beforeGross, 'tax' => $tax, 'kind' => 'correction_before'],
            'correction_after_attributes' => ['name' => $item->name, 'quantity' => round($beforeQuantity + (float) $item->quantity, 3), 'total_price_gross' => round($beforeGross + (float) $item->gross, 2), 'tax' => $tax, 'kind' => 'correction_after'],
        ];
    }

    private static function correctedId(Invoice $invoice): ?int
    {
        $id = $invoice->correctedInvoice?->external_id;

        return $id === null ? null : (int) $id;
    }

    /**
     * @param array<array-key, mixed> $response
     */
    public static function externalId(array $response): ?string
    {
        return self::text($response, 'id');
    }

    /**
     * @param array<array-key, mixed> $response
     */
    public static function externalToken(array $response): ?string
    {
        return self::text($response, 'token');
    }

    /**
     * @param array<array-key, mixed> $response
     */
    public static function number(array $response): ?string
    {
        return self::text($response, 'number');
    }

    /**
     * Publiczny adres faktury w Fakturowni (z tokenu faktury) albo null.
     *
     * @param array<array-key, mixed> $response
     */
    public static function url(array $response, string $subdomain): ?string
    {
        $token = self::externalToken($response);

        return $token === null ? null : 'https://' . $subdomain . '.fakturownia.pl/invoice/' . rawurlencode($token);
    }

    /**
     * @param array<array-key, mixed> $response
     */
    private static function text(array $response, string $key): ?string
    {
        $value = $response[$key] ?? null;
        $value = is_string($value) || is_int($value) ? trim((string) $value) : '';

        return $value === '' ? null : $value;
    }
}
