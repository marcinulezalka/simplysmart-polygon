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

namespace Simplysmart\Polygon\Invoicing;

use Carbon\CarbonImmutable;
use Illuminate\Config\Repository as Config;
use Illuminate\Database\ConnectionInterface;
use Simplysmart\Polygon\Database\ColumnNames;
use Simplysmart\Polygon\Enums\InvoiceKind;
use Simplysmart\Polygon\Enums\InvoiceSource;
use Simplysmart\Polygon\Enums\InvoiceStatus;
use Simplysmart\Polygon\Enums\InvoiceTax;
use Simplysmart\Polygon\Integrations\Fakturownia\TaxRateCode;
use Simplysmart\Polygon\Jobs\SendInvoiceJob;
use Simplysmart\Polygon\Localization\PackageText;
use Simplysmart\Polygon\Models\Contractor;
use Simplysmart\Polygon\Models\Invoice;
use Simplysmart\Polygon\Models\InvoiceItem;
use Simplysmart\Polygon\Models\Organization;
use Simplysmart\Polygon\Support\PolygonConfig;
use Throwable;

/**
 * Wystawienie faktury kontrahentowi przez organizację główną klienta (docs/baza-danych.md §21): w jednej transakcji
 * powstaje faktura z migawką sprzedawcy (organizacja główna) i nabywcy (kontrahent), pozycjami i sumami policzonymi
 * przez InvoiceAmounts, w stanie „w kolejce”, a po zatwierdzeniu transakcji zadanie Jobs\SendInvoiceJob wysyła ją do
 * systemu fakturowego. Numer nadaje Fakturownia — do wysyłki faktura ma numer roboczy. Wymagane: aktywne konto
 * organizacji, kontrahent z organizacji objętej kontem, co najmniej jedna pozycja z nazwą, ilością większą od zera,
 * ceną i stawką tłumaczalną na format Fakturowni, termin płatności nie wcześniejszy niż data wystawienia.
 * Odmowa to InvoicingRejected z polem formularza (pozycje: `items.<indeks>.<pole>`). Pozycje z ceną brutto
 * (InvoiceItemData::gross(), wszystkie albo żadna) dają fakturę liczoną od brutto (`prices_gross`); correct() wystawia
 * fakturę korygującą do zera, a correctPartially() — korektę części pozycji (ilość i kwota brutto).
 */
final readonly class IssueInvoice
{
    /** Prefiks numeru roboczego faktury przed wysyłką. */
    public const string DRAFT_PREFIX = 'ROBOCZA/';

    public function __construct(
        private InvoicingAccounts $accounts,
        private ConnectionInterface $db,
        private Config $config,
    ) {}

    /**
     * @throws InvoicingRejected
     */
    public function issue(Organization $organization, Contractor $contractor, InvoiceData $data): Invoice
    {
        $account = $this->accounts->of($organization) ?? throw new InvoicingRejected('account', PackageText::get('invoicing.account_missing'));
        $seller = $this->accounts->root($organization);

        if (! in_array($contractor->organization_id, $this->accounts->organizationIds($account), true)) {
            throw new InvoicingRejected(Contractor::FOREIGN_KEY, PackageText::get('invoicing.contractor_foreign'));
        }

        if ($data->paymentDue !== null && $data->paymentDue->startOfDay()->lessThan($data->issueDate->startOfDay())) {
            throw new InvoicingRejected(Invoice::PAYMENT_DUE, PackageText::get('invoicing.payment_due_before_issue'));
        }

        $items = $this->items($data);
        $currency = strtoupper(trim($data->currencyCode ?? $this->config->string(PolygonConfig::CURRENCY)));

        if (preg_match('/^[A-Z]{3}$/', $currency) !== 1) {
            throw new InvoicingRejected(Invoice::CURRENCY_CODE, PackageText::get('invoicing.currency_invalid'));
        }

        $invoice = $this->db->transaction(function () use ($seller, $contractor, $data, $items, $currency): Invoice {
            $invoice = new Invoice();
            $invoice->forceFill([
                Organization::FOREIGN_KEY => $seller->id,
                Contractor::FOREIGN_KEY => $contractor->id,
                ColumnNames::NAME => self::DRAFT_PREFIX . $data->issueDate->format('Ymd') . '/' . strtoupper(bin2hex(random_bytes(3))),
                ColumnNames::STATUS => InvoiceStatus::Queued,
                Invoice::KIND => $data->kind,
                Invoice::ISSUE_DATE => $data->issueDate->toDateString(),
                Invoice::SELL_DATE => $data->sellDate->toDateString(),
                Invoice::PAYMENT_DUE => $data->paymentDue?->toDateString(),
                Invoice::PAYMENT_METHOD => $data->paymentMethod,
                Invoice::CURRENCY_CODE => $currency,
                Invoice::PRICES_GROSS => $data->items[0]->unitPriceGross !== null,
                Invoice::TOTAL_NET => InvoiceAmounts::sum(array_map(static fn(array $item): string => $item['amounts']['net'], $items)),
                Invoice::TOTAL_VAT => InvoiceAmounts::sum(array_map(static fn(array $item): string => $item['amounts']['vat'], $items)),
                Invoice::TOTAL_GROSS => InvoiceAmounts::sum(array_map(static fn(array $item): string => $item['amounts']['gross'], $items)),
                Invoice::SELLER_NAME => $seller->name,
                Invoice::SELLER_NIP => $seller->nip,
                Invoice::SELLER_STREET => $seller->street,
                Invoice::SELLER_POSTAL_CODE => $seller->postal_code,
                Invoice::SELLER_CITY => $seller->city,
                Invoice::SELLER_COUNTRY_CODE => $seller->country_code,
                Invoice::BUYER_NAME => $contractor->name,
                Invoice::BUYER_NIP => $contractor->nip,
                Invoice::BUYER_STREET => $contractor->street,
                Invoice::BUYER_POSTAL_CODE => $contractor->postal_code,
                Invoice::BUYER_CITY => $contractor->city,
                Invoice::BUYER_COUNTRY_CODE => $contractor->country_code,
                Invoice::NOTES => trim((string) $data->notes) === '' ? null : trim((string) $data->notes),
            ])->save();

            foreach ($items as $index => $item) {
                $model = new InvoiceItem();
                $model->forceFill([
                    Invoice::FOREIGN_KEY => $invoice->id,
                    ColumnNames::SORT_ORDER => $index,
                    ...$item['attributes'],
                    InvoiceItem::NET => $item['amounts']['net'],
                    InvoiceItem::VAT => $item['amounts']['vat'],
                    InvoiceItem::GROSS => $item['amounts']['gross'],
                ])->save();
            }

            return $invoice;
        });

        SendInvoiceJob::dispatch($invoice->id);

        return $invoice;
    }

    /**
     * Faktura korygująca do zera: zdejmuje z każdej pozycji to, co zostało po wcześniejszych korektach.
     *
     * @throws InvoicingRejected gdy faktura nie jest fakturą VAT albo jest już skorygowana do zera
     */
    public function correct(Invoice $invoice, string $reason, ?CarbonImmutable $issueDate = null): Invoice
    {
        $lines = [];
        foreach ($this->remaining($invoice) as $itemId => [$quantity, $gross]) {
            if (bccomp($quantity, '0', 3) === 1 || bccomp($gross, '0', 2) === 1) {
                $lines[] = new CorrectionLine($itemId, $quantity, $gross);
            }
        }

        return $this->correctPartially($invoice, $reason, $lines, $issueDate);
    }

    /**
     * Faktura korygująca częściowa (np. zwrot części towaru): każda linia zdejmuje z pozycji ilość i kwotę brutto,
     * nie więcej, niż zostało po wcześniejszych korektach; pozycja zapamiętuje stan sprzed korekty. Korekta czeka na
     * wysyłkę faktury korygowanej (SendInvoice).
     *
     * @param list<CorrectionLine> $lines
     *
     * @throws InvoicingRejected gdy faktura nie jest fakturą VAT, linii brak albo przekraczają pozostały stan
     */
    public function correctPartially(Invoice $invoice, string $reason, array $lines, ?CarbonImmutable $issueDate = null): Invoice
    {
        if ($invoice->kind !== InvoiceKind::Vat) {
            throw new InvoicingRejected(Invoice::CORRECTED_INVOICE_ID, PackageText::get('invoicing.correction_not_allowed'));
        }
        if ($lines === []) {
            throw new InvoicingRejected('items', PackageText::get('invoicing.correction_nothing'));
        }
        $issueDate ??= CarbonImmutable::today();
        $invoice->loadMissing('items');
        $remaining = $this->remaining($invoice);
        $rows = [];
        foreach ($lines as $index => $line) {
            $item = $invoice->items->firstWhere(ColumnNames::ID, $line->itemId);
            $quantity = InvoiceAmounts::decimal($line->quantity);
            $gross = InvoiceAmounts::decimal($line->gross);
            [$leftQuantity, $leftGross] = $remaining[$line->itemId] ?? ['0', '0'];
            if (! $item instanceof InvoiceItem || $quantity === null || $gross === null
                || bccomp($quantity, $leftQuantity, 3) === 1 || bccomp($gross, $leftGross, 2) === 1
                || (bccomp($quantity, '0', 3) === 0 && bccomp($gross, '0', 2) === 0)) {
                throw new InvoicingRejected('items.' . $index, PackageText::get('invoicing.correction_exceeds'));
            }
            $amounts = InvoiceAmounts::fromGross($gross, $item->tax, $item->tax_percent);
            $rows[] = [$item, $quantity, $amounts, $leftQuantity, $leftGross];
        }
        $correction = $this->db->transaction(function () use ($invoice, $reason, $issueDate, $rows): Invoice {
            $correction = $invoice->replicate([ColumnNames::TOKEN, Invoice::EXTERNAL_ID, Invoice::EXTERNAL_TOKEN, Invoice::EXTERNAL_NUMBER, Invoice::EXTERNAL_URL, Invoice::EXTERNAL_STATUS, Invoice::EXTERNAL_UPDATED_AT, Invoice::PAID_AT, Invoice::SENT_AT, Invoice::ERROR]);
            $correction->setRelations([]);
            $correction->forceFill([
                ColumnNames::NAME => self::DRAFT_PREFIX . $issueDate->format('Ymd') . '/' . strtoupper(bin2hex(random_bytes(3))),
                ColumnNames::STATUS => InvoiceStatus::Queued,
                Invoice::KIND => InvoiceKind::Correction,
                Invoice::SOURCE => InvoiceSource::Local,
                Invoice::ISSUE_DATE => $issueDate->toDateString(),
                Invoice::CORRECTED_INVOICE_ID => $invoice->id,
                Invoice::CORRECTION_REASON => mb_substr(trim($reason), 0, 255),
                Invoice::TOTAL_NET => InvoiceAmounts::negate(InvoiceAmounts::sum(array_map(static fn(array $row): string => $row[2]['net'], $rows))),
                Invoice::TOTAL_VAT => InvoiceAmounts::negate(InvoiceAmounts::sum(array_map(static fn(array $row): string => $row[2]['vat'], $rows))),
                Invoice::TOTAL_GROSS => InvoiceAmounts::negate(InvoiceAmounts::sum(array_map(static fn(array $row): string => $row[2]['gross'], $rows))),
            ])->save();
            foreach ($rows as [$item, $quantity, $amounts, $leftQuantity, $leftGross]) {
                $line = $item->replicate([ColumnNames::TOKEN]);
                $line->setRelations([]);
                $line->forceFill([
                    Invoice::FOREIGN_KEY => $correction->id,
                    InvoiceItem::CORRECTED_ITEM_ID => $item->id,
                    InvoiceItem::BEFORE_QUANTITY => $leftQuantity,
                    InvoiceItem::BEFORE_GROSS => $leftGross,
                    InvoiceItem::QUANTITY => bcsub('0', $quantity, 3),
                    InvoiceItem::NET => InvoiceAmounts::negate($amounts['net']),
                    InvoiceItem::VAT => InvoiceAmounts::negate($amounts['vat']),
                    InvoiceItem::GROSS => InvoiceAmounts::negate($amounts['gross']),
                ])->save();
            }

            return $correction;
        });
        SendInvoiceJob::dispatch($correction->id);

        return $correction;
    }

    /**
     * Pozostały stan pozycji faktury po korektach: id pozycji → [ilość, wartość brutto].
     *
     * @return array<int, array{numeric-string, numeric-string}>
     */
    public function remaining(Invoice $invoice): array
    {
        $invoice->loadMissing('items');
        $state = [];
        foreach ($invoice->items as $item) {
            $state[$item->id] = [is_numeric($item->quantity) ? $item->quantity : '0', is_numeric($item->gross) ? $item->gross : '0'];
        }
        $query = InvoiceItem::query();
        $query->whereIn(InvoiceItem::CORRECTED_ITEM_ID, array_keys($state));
        foreach ($query->get() as $line) {
            $id = (int) $line->corrected_item_id;
            $state[$id] = [
                bcadd($state[$id][0], is_numeric($line->quantity) ? $line->quantity : '0', 3),
                bcadd($state[$id][1], is_numeric($line->gross) ? $line->gross : '0', 2),
            ];
        }

        return $state;
    }

    /**
     * Pozycje jako atrybuty modelu i policzone kwoty.
     *
     * @return list<array{attributes: array<string, mixed>, amounts: array{net: numeric-string, vat: numeric-string, gross: numeric-string}}>
     *
     * @throws InvoicingRejected
     */
    private function items(InvoiceData $data): array
    {
        if ($data->items === []) {
            throw new InvoicingRejected('items', PackageText::get('invoicing.items_required'));
        }

        $items = [];

        foreach ($data->items as $index => $item) {
            $field = static fn(string $name): string => 'items.' . $index . '.' . $name;
            $name = trim($item->name);
            $quantity = InvoiceAmounts::decimal($item->quantity);
            $gross = $item->unitPriceGross === null ? null : InvoiceAmounts::decimal($item->unitPriceGross);
            $price = $item->unitPriceGross === null ? InvoiceAmounts::decimal($item->unitPriceNet) : $gross;
            if (($item->unitPriceGross === null) !== ($data->items[0]->unitPriceGross === null)) {
                throw new InvoicingRejected('items', PackageText::get('invoicing.items_mixed_prices'));
            }
            $percent = $item->tax->hasPercentage() ? InvoiceAmounts::decimal($item->taxPercent) : null;

            if ($name === '') {
                throw new InvoicingRejected($field(ColumnNames::NAME), PackageText::get('invoicing.item_name_required'));
            }

            if ($quantity === null || bccomp($quantity, '0', 6) !== 1) {
                throw new InvoicingRejected($field(InvoiceItem::QUANTITY), PackageText::get('invoicing.item_quantity_invalid'));
            }

            if ($price === null) {
                throw new InvoicingRejected($field($gross === null && $item->unitPriceGross === null ? InvoiceItem::UNIT_PRICE_NET : InvoiceItem::UNIT_PRICE_GROSS), PackageText::get('invoicing.item_price_invalid'));
            }

            try {
                TaxRateCode::of($item->tax, $percent);
            } catch (Throwable) {
                throw new InvoicingRejected($field(InvoiceItem::TAX_PERCENT), PackageText::get('invoicing.item_tax_invalid'));
            }

            $unit = trim((string) $item->unit);
            $amounts = $gross === null ? InvoiceAmounts::of($quantity, $price, $item->tax, $percent) : InvoiceAmounts::ofGross($quantity, $gross, $item->tax, $percent);
            $items[] = [
                'attributes' => [
                    ColumnNames::NAME => $name,
                    InvoiceItem::QUANTITY => $quantity,
                    InvoiceItem::UNIT => $unit === '' ? null : $unit,
                    InvoiceItem::UNIT_PRICE_NET => $gross === null ? $price : bcdiv($amounts['net'], $quantity, 2),
                    InvoiceItem::UNIT_PRICE_GROSS => $gross,
                    InvoiceItem::TAX_RATE_ID => $item->taxRateId,
                    InvoiceItem::TAX => $item->tax,
                    InvoiceItem::TAX_PERCENT => $item->tax === InvoiceTax::Rate ? $percent : null,
                ],
                'amounts' => $amounts,
            ];
        }

        return $items;
    }
}
