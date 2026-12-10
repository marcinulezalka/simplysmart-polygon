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

namespace Simplysmart\Polygon\Tests\Integration\Invoicing;

use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Factory as HttpFactory;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Simplysmart\Polygon\Contractors\ContractorData;
use Simplysmart\Polygon\Contractors\SaveContractor;
use Simplysmart\Polygon\Enums\InvoiceKind;
use Simplysmart\Polygon\Enums\InvoiceStatus;
use Simplysmart\Polygon\Enums\InvoiceTax;
use Simplysmart\Polygon\Invoicing\CorrectionLine;
use Simplysmart\Polygon\Invoicing\InvoiceAmounts;
use Simplysmart\Polygon\Invoicing\InvoiceData;
use Simplysmart\Polygon\Invoicing\InvoiceItemData;
use Simplysmart\Polygon\Invoicing\InvoicingRejected;
use Simplysmart\Polygon\Invoicing\IssueInvoice;
use Simplysmart\Polygon\Invoicing\SaveInvoicingAccount;
use Simplysmart\Polygon\Jobs\SendInvoiceJob;
use Simplysmart\Polygon\Models\Contractor;
use Simplysmart\Polygon\Models\Invoice;
use Simplysmart\Polygon\Models\InvoiceItem;
use Simplysmart\Polygon\Models\Organization;
use Simplysmart\Polygon\Tests\Fixtures\Fakturownia\FakturowniaStubs;
use Tests\TestCase;

/**
 * Faktury od cen brutto i korekty do zera (docs/baza-danych.md §21): kwoty od brutto (suma brutto = zapłacona kwota),
 * pozycje z ceną brutto w Fakturowni (`keep_gross`), odmowa mieszanych pozycji, korekta z ujemnymi pozycjami czekająca
 * na wysłanie faktury korygowanej i jej wysyłka jako `kind: correction` z treścią przed i po.
 */
class InvoiceGrossAndCorrectionTest extends TestCase
{
    use RefreshDatabase;

    private Organization $root;

    private Contractor $contractor;

    protected function setUp(): void
    {
        parent::setUp();
        Http::preventStrayRequests();
        Queue::fake();
        $this->root = $this->organization('Sklep', ['nip' => '5261040828', 'street' => 'ul. Prosta 2', 'postal_code' => '90-001', 'city' => 'Łódź', 'country_code' => 'PL']);
        $this->fakeResponses(['*account.json*' => FakturowniaStubs::response('account.ok')]);
        $this->app->make(SaveInvoicingAccount::class)->save($this->root, 'sklep', 'secret-api-token', null);
        $this->contractor = $this->app->make(SaveContractor::class)->save($this->root, new ContractorData('Jan Kowalski', street: 'ul. Prosta 1', postalCode: '00-001', city: 'Warszawa', countryCode: 'PL'));
    }

    public function test_gross_amounts_keep_the_paid_total(): void
    {
        $this->assertSame(['net' => '203.25', 'vat' => '46.75', 'gross' => '250.00'], InvoiceAmounts::ofGross('1', '250', InvoiceTax::Rate, '23'));
        $this->assertSame(['net' => '0.80', 'vat' => '0.19', 'gross' => '0.99'], InvoiceAmounts::ofGross('1', '0.99', InvoiceTax::Rate, '23'));
        $this->assertSame(['net' => '30.00', 'vat' => '0.00', 'gross' => '30.00'], InvoiceAmounts::ofGross('2', '15', InvoiceTax::Exempt, null));
        $this->assertSame('-1.01', InvoiceAmounts::sum(['1.01', '-2.02']));
    }

    public function test_a_gross_invoice_is_sent_with_gross_positions(): void
    {
        $invoice = $this->issue();
        $this->assertSame([true, '510.41', '100.89', '611.30'], [$invoice->prices_gross, $invoice->total_net, $invoice->total_vat, $invoice->total_gross], 'Suma brutto to zapłacona kwota: 2 × 250 + 96,30 + 15.');
        $this->assertSame(['250.00', '203.25'], [$this->firstItem($invoice)->unit_price_gross, $this->firstItem($invoice)->unit_price_net]);

        $this->send($invoice, '9001');

        Http::assertSent(static fn(Request $request): bool => $request->method() === 'POST' && str_ends_with($request->url(), '/invoices.json')
            && data_get($request->data(), 'invoice.calculating_strategy.position') === 'keep_gross'
            && data_get($request->data(), 'invoice.positions.0.total_price_gross') === 500.0 && data_get($request->data(), 'invoice.positions.0.price_gross') === 250.0
            && data_get($request->data(), 'invoice.positions.0.price_net') === null);
    }

    public function test_mixed_net_and_gross_items_are_refused(): void
    {
        $today = CarbonImmutable::today();
        try {
            $this->app->make(IssueInvoice::class)->issue($this->root, $this->contractor, new InvoiceData($today, $today, [
                InvoiceItemData::gross('Kurtka', '1', '250', InvoiceTax::Rate, '23'),
                new InvoiceItemData('Dostawa', '1', '10', InvoiceTax::Rate, '23'),
            ]));
            $this->fail('Mieszane pozycje powinny zostać odrzucone.');
        } catch (InvoicingRejected $rejected) {
            $this->assertSame('items', $rejected->field);
        }
    }

    public function test_a_correction_to_zero_waits_for_the_original_and_is_sent_as_a_correction(): void
    {
        $invoice = $this->issue();
        $correction = $this->app->make(IssueInvoice::class)->correct($invoice, 'Anulowanie zamówienia');

        $this->assertSame([InvoiceKind::Correction, $invoice->id, '-611.30', 'Anulowanie zamówienia'], [$correction->kind, $correction->corrected_invoice_id, $correction->total_gross, $correction->correction_reason]);
        $this->assertSame(['-2.000', '-500.00'], [$this->firstItem($correction)->quantity, $this->firstItem($correction)->gross]);
        Queue::assertPushed(SendInvoiceJob::class, static fn(SendInvoiceJob $job): bool => $job->invoiceId === $correction->id);

        $this->fakeResponses([]);
        $this->app->call([new SendInvoiceJob($correction->id), 'handle']);
        $this->assertSame(InvoiceStatus::Queued, $correction->refresh()->status, 'Korekta czeka na fakturę korygowaną.');
        Http::assertNothingSent();

        $this->send($invoice, '9001');
        $this->send($correction, '9002');
        $this->assertSame(InvoiceStatus::Sent, $correction->refresh()->status);
        Http::assertSent(static fn(Request $request): bool => $request->method() === 'POST' && str_ends_with($request->url(), '/invoices.json')
            && data_get($request->data(), 'invoice.kind') === 'correction' && data_get($request->data(), 'invoice.invoice_id') === 9001
            && data_get($request->data(), 'invoice.from_invoice_id') === 9001 && data_get($request->data(), 'invoice.correction_reason') === 'Anulowanie zamówienia'
            && data_get($request->data(), 'invoice.positions.0.quantity') === -2.0 && data_get($request->data(), 'invoice.positions.0.correction_before_attributes.quantity') === 2.0
            && data_get($request->data(), 'invoice.positions.0.correction_after_attributes.total_price_gross') === 0.0);

        $this->expectException(InvoicingRejected::class);
        $this->app->make(IssueInvoice::class)->correct($invoice->refresh(), 'Drugi raz — faktura jest już na zero');
    }

    public function test_partial_corrections_take_only_what_is_left(): void
    {
        $invoice = $this->issue();
        $jacket = $this->firstItem($invoice);
        $issue = $this->app->make(IssueInvoice::class);

        $first = $issue->correctPartially($invoice, 'Zwrot 1 szt.', [new CorrectionLine($jacket->id, '1', '245')]);
        $this->assertSame(['-1.000', '-245.00', '2.000', '500.00', '-245.00'], [$this->firstItem($first)->quantity, $this->firstItem($first)->gross, $this->firstItem($first)->before_quantity, $this->firstItem($first)->before_gross, $first->total_gross]);
        $this->assertSame(['1.000', '255.00'], $issue->remaining($invoice)[$jacket->id]);

        try {
            $issue->correctPartially($invoice, 'Za dużo', [new CorrectionLine($jacket->id, '2', '10')]);
            $this->fail('Korekta ponad pozostały stan powinna zostać odrzucona.');
        } catch (InvoicingRejected $rejected) {
            $this->assertSame('items.0', $rejected->field);
        }

        $rest = $issue->correct($invoice, 'Anulowanie');
        $this->assertSame(['-1.000', '-255.00', '1.000', '255.00'], [$this->firstItem($rest)->quantity, $this->firstItem($rest)->gross, $this->firstItem($rest)->before_quantity, $this->firstItem($rest)->before_gross]);
        $this->assertSame('-366.30', $rest->total_gross);

        $invoice->forceFill(['external_id' => '9001', 'status' => InvoiceStatus::Sent])->save();
        $this->send($first, '9002');
        Http::assertSent(static fn(Request $request): bool => data_get($request->data(), 'invoice.kind') === 'correction'
            && data_get($request->data(), 'invoice.positions.0.correction_before_attributes.quantity') === 2.0
            && data_get($request->data(), 'invoice.positions.0.correction_after_attributes.quantity') === 1.0
            && data_get($request->data(), 'invoice.positions.0.correction_after_attributes.total_price_gross') === 255.0);
    }

    private function firstItem(Invoice $invoice): InvoiceItem
    {
        $item = $invoice->items->first();
        $this->assertInstanceOf(InvoiceItem::class, $item);

        return $item;
    }

    private function issue(): Invoice
    {
        $today = CarbonImmutable::today();

        return $this->app->make(IssueInvoice::class)->issue($this->root, $this->contractor, new InvoiceData($today, $today, [
            InvoiceItemData::gross('Kurtka', '2', '250', InvoiceTax::Rate, '23'),
            InvoiceItemData::gross('Książka', '1', '96,30', InvoiceTax::Rate, '5'),
            InvoiceItemData::gross('Dostawa', '1', '15', InvoiceTax::Rate, '23'),
        ]));
    }

    private function send(Invoice $invoice, string $id): void
    {
        $this->fakeResponses([
            '*clients.json?*' => FakturowniaStubs::response('clients.empty'),
            '*clients.json' => FakturowniaStubs::response('client.created'),
            '*invoices.json?*oid=*' => FakturowniaStubs::response('invoices.by-oid.empty'),
            '*invoices.json' => FakturowniaStubs::response('invoice.created', ['id' => (int) $id, 'oid' => $invoice->token]),
        ]);
        $this->app->call([new SendInvoiceJob($invoice->id), 'handle']);
    }

    /**
     * @param array<string, mixed> $responses
     */
    private function fakeResponses(array $responses): void
    {
        Http::swap(new HttpFactory());
        Http::preventStrayRequests();
        Http::fake($responses);
    }
}
