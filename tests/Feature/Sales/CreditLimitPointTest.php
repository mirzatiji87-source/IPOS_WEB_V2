<?php
namespace Tests\Feature\Sales;

use App\Models\Customer;
use App\Models\Item;
use App\Models\PointSetting;
use App\Models\PointTransaction;
use App\Models\SalesInvoice;
use App\Models\User;
use App\Services\StockService;
use Database\Seeders\DatabaseSeeder;
use Tests\TestCase;

class CreditLimitPointTest extends TestCase
{
    private User $admin;
    private Customer $customer;
    private Item $item;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
        $this->admin = User::where('email', 'admin@ipos.local')->firstOrFail();
        $this->customer = Customer::where('code', 'CUS001')->firstOrFail();
        $this->item = Item::where('code', 'ITM001')->firstOrFail();
        app(StockService::class)->stockIn($this->item, null, '10', '7000', 'Seed', 1, '2026-01-01 00:00:00');
    }

    private function invoicePayload(array $overrides = []): array
    {
        return array_merge([
            'transaction_date' => '2026-01-02',
            'customer_id' => $this->customer->id,
            'channel' => 'backoffice',
            'items' => [['item_id' => $this->item->id, 'qty_unit' => 2, 'unit_price' => 10000]],
        ], $overrides);
    }

    public function test_invoice_exceeding_credit_limit_is_rejected_without_side_effects(): void
    {
        $this->customer->update(['credit_limit' => '15000.00']);

        $this->actingAs($this->admin)->post('/sales/invoices', $this->invoicePayload())
            ->assertSessionHasErrors('customer_id');

        $this->assertDatabaseCount('sales_invoices', 0);
        $this->assertSame('10.0000', app(StockService::class)->balance($this->item->id));
        $this->assertSame('0.00', (string) $this->customer->fresh()->point_balance);
    }

    public function test_credit_limit_counts_existing_posted_outstanding(): void
    {
        $this->customer->update(['credit_limit' => '30000.00']);

        $this->actingAs($this->admin)->post('/sales/invoices', $this->invoicePayload())
            ->assertRedirect()->assertSessionHasNoErrors();
        $this->assertDatabaseCount('sales_invoices', 1);

        $this->actingAs($this->admin)->post('/sales/invoices', $this->invoicePayload())
            ->assertSessionHasErrors('customer_id');
        $this->assertDatabaseCount('sales_invoices', 1);

        $this->actingAs($this->admin)->post('/sales/payments', [
            'transaction_date' => '2026-01-03',
            'customer_id' => $this->customer->id,
            'method' => 'cash',
            'amount' => 10000,
        ])->assertRedirect()->assertSessionHasNoErrors();

        $this->actingAs($this->admin)->post('/sales/invoices', $this->invoicePayload())
            ->assertRedirect()->assertSessionHasNoErrors();
        $this->assertDatabaseCount('sales_invoices', 2);
    }

    public function test_fully_paid_invoice_does_not_consume_credit_limit(): void
    {
        $this->customer->update(['credit_limit' => '10000.00']);
        $payload = $this->invoicePayload([
            'items' => [['item_id' => $this->item->id, 'qty_unit' => 1, 'unit_price' => 10000]],
            'payments' => [['method' => 'cash', 'amount' => 10000]],
        ]);

        $this->actingAs($this->admin)->post('/sales/invoices', $payload)
            ->assertRedirect()->assertSessionHasNoErrors();
        $first = SalesInvoice::firstOrFail();
        $this->assertSame('0.00', (string) $first->outstanding);

        $this->actingAs($this->admin)->post('/sales/invoices', [
            'transaction_date' => '2026-01-03',
            'customer_id' => $this->customer->id,
            'channel' => 'backoffice',
            'items' => [['item_id' => $this->item->id, 'qty_unit' => 1, 'unit_price' => 10000]],
        ])->assertRedirect()->assertSessionHasNoErrors();
        $this->assertDatabaseCount('sales_invoices', 2);
    }

    public function test_points_redeem_blocked_when_redeem_rate_unset(): void
    {
        PointSetting::current()->update(['redeem_value_per_point' => null]);
        $this->customer->update(['point_balance' => '100.00']);

        $this->actingAs($this->admin)->post('/sales/invoices', $this->invoicePayload(['points_redeem' => 10]))
            ->assertSessionHasErrors('points_redeem');

        $this->assertDatabaseCount('sales_invoices', 0);
        $this->assertDatabaseCount('point_transactions', 0);
        $this->assertSame('100.00', (string) $this->customer->fresh()->point_balance);
        $this->assertSame('10.0000', app(StockService::class)->balance($this->item->id));
    }

    public function test_points_redeem_exceeding_remaining_bill_is_rejected(): void
    {
        PointSetting::current()->update(['redeem_value_per_point' => '1000.00']);
        $this->customer->update(['point_balance' => '100.00']);

        $this->actingAs($this->admin)->post('/sales/invoices', $this->invoicePayload([
            'payments' => [['method' => 'cash', 'amount' => 15000]],
            'points_redeem' => 10,
        ]))->assertSessionHasErrors('points_redeem');

        $this->assertDatabaseCount('sales_invoices', 0);
        $this->assertDatabaseCount('point_transactions', 0);
        $this->assertSame('100.00', (string) $this->customer->fresh()->point_balance);
    }

    public function test_points_redeem_insufficient_balance_is_rejected(): void
    {
        PointSetting::current()->update(['redeem_value_per_point' => '100.00']);
        $this->customer->update(['point_balance' => '5.00']);

        $this->actingAs($this->admin)->post('/sales/invoices', $this->invoicePayload(['points_redeem' => 10]))
            ->assertSessionHasErrors('point');

        $this->assertDatabaseCount('sales_invoices', 0);
        $this->assertDatabaseCount('point_transactions', 0);
        $this->assertSame('5.00', (string) $this->customer->fresh()->point_balance);
    }

    public function test_configured_points_redeem_reduces_balance_and_outstanding(): void
    {
        PointSetting::current()->update(['redeem_value_per_point' => '500.00', 'earn_enabled' => false]);
        $this->customer->update(['point_balance' => '100.00']);

        $this->actingAs($this->admin)->post('/sales/invoices', $this->invoicePayload(['points_redeem' => 10]))
            ->assertRedirect()->assertSessionHasNoErrors();

        $invoice = SalesInvoice::firstOrFail();
        $this->assertSame('10.00', (string) $invoice->points_redeemed);
        $this->assertSame('5000.00', (string) $invoice->paid_amount);
        $this->assertSame('15000.00', (string) $invoice->outstanding);
        $this->assertSame('90.00', (string) $this->customer->fresh()->point_balance);

        $trx = PointTransaction::where('customer_id', $this->customer->id)->firstOrFail();
        $this->assertSame('redeem', $trx->type);
        $this->assertSame('-10.00', (string) $trx->points);
        $this->assertSame('90.00', (string) $trx->balance_after);
        $this->assertSame((int) $invoice->id, (int) $trx->source_id);
    }
}
