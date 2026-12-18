<?php
namespace Tests\Feature\Sales;

use App\Models\Customer;
use App\Models\Item;
use App\Models\Salesperson;
use App\Services\StockService;
use Database\Seeders\DatabaseSeeder;
use Tests\TestCase;

class SalesTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
        $this->user = \App\Models\User::where('email', 'admin@ipos.local')->firstOrFail();
        $this->stockIn(20, 7000);
    }
    private $user;
    private function stockIn(int $qty, int $cost): void
    {
        $item = Item::where('code', 'ITM001')->firstOrFail();
        app(StockService::class)->stockIn($item, null, (string) $qty, (string) $cost, 'Seed', 1, '2026-01-01 00:00:00');
    }

    public function test_sales_order_does_not_reduce_stock(): void
    {
        $customer = Customer::firstOrFail();
        $item = Item::where('code', 'ITM001')->firstOrFail();
        $this->actingAs($this->user)->post('/sales/orders', [
            'transaction_date' => '2026-01-02', 'customer_id' => $customer->id,
            'items' => [['item_id' => $item->id, 'qty_unit' => 3, 'unit_price' => 10000]],
        ])->assertRedirect();
        $this->assertSame('20.0000', app(StockService::class)->balance($item->id));
    }

    public function test_invoice_from_so_requires_so_item_link_and_derives_so(): void
    {
        $customer = Customer::firstOrFail();
        $item = Item::where('code', 'ITM001')->firstOrFail();
        $this->actingAs($this->user)->post('/sales/orders', [
            'transaction_date' => '2026-01-02', 'customer_id' => $customer->id,
            'items' => [['item_id' => $item->id, 'qty_unit' => 3, 'unit_price' => 10000]],
        ])->assertRedirect();
        $so = \App\Models\SalesOrder::firstOrFail();
        $soi = $so->items()->firstOrFail();

        $this->actingAs($this->user)->post('/sales/invoices', [
            'transaction_date' => '2026-01-03', 'customer_id' => $customer->id, 'sales_order_id' => $so->id, 'channel' => 'backoffice',
            'items' => [['item_id' => $item->id, 'qty_unit' => 3, 'unit_price' => 10000]],
        ])->assertSessionHasErrors('items');
        $this->assertDatabaseCount('sales_invoices', 0);

        $this->actingAs($this->user)->post('/sales/invoices', [
            'transaction_date' => '2026-01-03', 'channel' => 'backoffice',
            'items' => [['sales_order_item_id' => $soi->id, 'item_id' => $item->id, 'qty_unit' => 3, 'unit_price' => 10000]],
        ])->assertRedirect()->assertSessionHasNoErrors();
        $invoice = \App\Models\SalesInvoice::firstOrFail();
        $this->assertSame((int) $so->id, (int) $invoice->sales_order_id);
        $this->assertSame((int) $customer->id, (int) $invoice->customer_id);
        $this->assertSame('3.0000', (string) $soi->fresh()->invoiced_qty_base);
        $this->assertSame('fulfilled', $so->fresh()->status);
    }

    public function test_backoffice_sale_reduces_stock_and_creates_ar(): void
    {
        $customer = Customer::firstOrFail();
        $item = Item::where('code', 'ITM001')->firstOrFail();
        $this->actingAs($this->user)->post('/sales/invoices', [
            'transaction_date' => '2026-01-02', 'customer_id' => $customer->id, 'channel' => 'backoffice',
            'items' => [['item_id' => $item->id, 'qty_unit' => 2, 'unit_price' => 10000]],
        ])->assertRedirect();
        $this->assertSame('18.0000', app(StockService::class)->balance($item->id));
        $inv = \App\Models\SalesInvoice::firstOrFail();
        $this->assertSame('20000.00', (string) $inv->grand_total);
        $this->assertSame('20000.00', (string) $inv->outstanding);
        $this->assertSame('14000.00', (string) $inv->cogs_amount);
    }

    public function test_sales_payment_partial(): void
    {
        $customer = Customer::firstOrFail();
        $item = Item::where('code', 'ITM001')->firstOrFail();
        $this->actingAs($this->user)->post('/sales/invoices', [
            'transaction_date' => '2026-01-02', 'customer_id' => $customer->id, 'channel' => 'backoffice',
            'items' => [['item_id' => $item->id, 'qty_unit' => 2, 'unit_price' => 10000]],
        ]);
        $this->actingAs($this->user)->post('/sales/payments', [
            'transaction_date' => '2026-01-03', 'customer_id' => $customer->id, 'method' => 'cash', 'amount' => 12000,
        ])->assertRedirect();
        $inv = \App\Models\SalesInvoice::firstOrFail()->fresh();
        $this->assertSame('12000.00', (string) $inv->paid_amount);
        $this->assertSame('8000.00', (string) $inv->outstanding);
    }

    public function test_dp_allocation_fifo(): void
    {
        $customer = Customer::firstOrFail();
        $item = Item::where('code', 'ITM001')->firstOrFail();
        // DP first
        $this->actingAs($this->user)->post('/sales/order-payments', [
            'transaction_date' => '2026-01-01', 'customer_id' => $customer->id, 'method' => 'cash', 'amount' => 15000,
        ])->assertRedirect();
        // Sale after
        $this->actingAs($this->user)->post('/sales/invoices', [
            'transaction_date' => '2026-01-02', 'customer_id' => $customer->id, 'channel' => 'backoffice',
            'items' => [['item_id' => $item->id, 'qty_unit' => 2, 'unit_price' => 10000]],
        ])->assertRedirect();
        $inv = \App\Models\SalesInvoice::firstOrFail()->fresh();
        $this->assertSame('15000.00', (string) $inv->dp_applied_amount);
        $this->assertSame('5000.00', (string) $inv->outstanding);
    }

    public function test_sale_insufficient_stock_rejected(): void
    {
        $customer = Customer::firstOrFail();
        $item = Item::where('code', 'ITM001')->firstOrFail();
        $this->actingAs($this->user)->post('/sales/invoices', [
            'transaction_date' => '2026-01-02', 'customer_id' => $customer->id, 'channel' => 'backoffice',
            'items' => [['item_id' => $item->id, 'qty_unit' => 999, 'unit_price' => 10000]],
        ])->assertSessionHasErrors();
    }

    public function test_four_salespeople_max(): void
    {
        $customer = Customer::firstOrFail();
        $item = Item::where('code', 'ITM001')->firstOrFail();
        $sps = [1, 2, 3, 4, 5];
        foreach ($sps as $i) {
            Salesperson::updateOrCreate(['code' => 'SP' . $i], ['name' => 'Sales ' . $i, 'is_active' => true]);
        }
        $ids = Salesperson::whereIn('code', ['SP1','SP2','SP3','SP4','SP5'])->pluck('id')->all();
        $this->actingAs($this->user)->post('/sales/invoices', [
            'transaction_date' => '2026-01-02', 'customer_id' => $customer->id, 'channel' => 'backoffice',
            'salesperson_ids' => $ids,
            'items' => [['item_id' => $item->id, 'qty_unit' => 1, 'unit_price' => 10000]],
        ])->assertSessionHasErrors('salesperson_ids');
    }

    public function test_return_over_qty_rejected(): void
    {
        $customer = Customer::firstOrFail();
        $item = Item::where('code', 'ITM001')->firstOrFail();
        $this->actingAs($this->user)->post('/sales/invoices', [
            'transaction_date' => '2026-01-02', 'customer_id' => $customer->id, 'channel' => 'backoffice',
            'items' => [['item_id' => $item->id, 'qty_unit' => 2, 'unit_price' => 10000]],
        ]);
        $sii = \App\Models\SalesInvoiceItem::firstOrFail();
        $this->actingAs($this->user)->post('/sales/returns', [
            'transaction_date' => '2026-01-04', 'customer_id' => $customer->id, 'sales_invoice_id' => $sii->sales_invoice_id, 'refund_method' => 'credit_memo',
            'items' => [['sales_invoice_item_id' => $sii->id, 'item_id' => $item->id, 'qty_unit' => 5]],
        ])->assertSessionHasErrors('items');
    }

    public function test_cumulative_returns_cannot_exceed_sold_quantity(): void
    {
        $customer = Customer::firstOrFail();
        $item = Item::where('code', 'ITM001')->firstOrFail();
        $this->actingAs($this->user)->post('/sales/invoices', [
            'transaction_date' => '2026-01-02', 'customer_id' => $customer->id, 'channel' => 'backoffice',
            'items' => [['item_id' => $item->id, 'qty_unit' => 3, 'unit_price' => 10000]],
        ])->assertRedirect()->assertSessionHasNoErrors();
        $inv = \App\Models\SalesInvoice::firstOrFail();
        $sii = $inv->items()->firstOrFail();

        $returnPayload = fn (int $qty) => [
            'transaction_date' => '2026-01-04', 'customer_id' => $customer->id, 'sales_invoice_id' => $inv->id,
            'refund_method' => 'credit_memo',
            'items' => [['sales_invoice_item_id' => $sii->id, 'item_id' => $item->id, 'qty_unit' => $qty]],
        ];

        $this->actingAs($this->user)->post('/sales/returns', $returnPayload(2))
            ->assertRedirect()->assertSessionHasNoErrors();
        $this->assertSame('2.0000', (string) $sii->fresh()->returned_qty_base);
        $this->assertSame('19.0000', app(StockService::class)->balance($item->id));

        $this->actingAs($this->user)->post('/sales/returns', $returnPayload(2))
            ->assertSessionHasErrors('items');
        $this->assertDatabaseCount('sales_returns', 1);
        $this->assertSame('2.0000', (string) $sii->fresh()->returned_qty_base);
        $this->assertSame('19.0000', app(StockService::class)->balance($item->id));

        $this->actingAs($this->user)->post('/sales/returns', $returnPayload(1))
            ->assertRedirect()->assertSessionHasNoErrors();
        $this->assertDatabaseCount('sales_returns', 2);
        $this->assertSame('3.0000', (string) $sii->fresh()->returned_qty_base);
        $this->assertSame('20.0000', app(StockService::class)->balance($item->id));
        $returnedTotal = \App\Models\SalesReturn::where('status', 'posted')->sum('grand_total');
        $this->assertEquals(30000.0, (float) $returnedTotal);
    }

    public function test_return_from_invoice_requires_invoice_item_link(): void
    {
        $customer = Customer::firstOrFail();
        $item = Item::where('code', 'ITM001')->firstOrFail();
        $this->actingAs($this->user)->post('/sales/invoices', [
            'transaction_date' => '2026-01-02', 'customer_id' => $customer->id, 'channel' => 'backoffice',
            'items' => [['item_id' => $item->id, 'qty_unit' => 2, 'unit_price' => 10000]],
        ])->assertRedirect();
        $inv = \App\Models\SalesInvoice::firstOrFail();
        $this->actingAs($this->user)->post('/sales/returns', [
            'transaction_date' => '2026-01-04', 'customer_id' => $customer->id, 'sales_invoice_id' => $inv->id, 'refund_method' => 'credit_memo',
            'items' => [['item_id' => $item->id, 'qty_unit' => 1]],
        ])->assertSessionHasErrors('items');
        $this->assertSame('0.0000', (string) \App\Models\SalesInvoiceItem::firstOrFail()->returned_qty_base);
        $this->assertDatabaseCount('sales_returns', 0);
    }

    public function test_return_credit_memo_restores_stock_creates_credit_and_balanced_ledger(): void
    {
        $customer = Customer::firstOrFail();
        $item = Item::where('code', 'ITM001')->firstOrFail();
        $this->actingAs($this->user)->post('/sales/invoices', [
            'transaction_date' => '2026-01-02', 'customer_id' => $customer->id, 'channel' => 'backoffice',
            'items' => [['item_id' => $item->id, 'qty_unit' => 2, 'unit_price' => 10000]],
        ])->assertRedirect();
        $sii = \App\Models\SalesInvoiceItem::firstOrFail();
        $this->actingAs($this->user)->post('/sales/returns', [
            'transaction_date' => '2026-01-04', 'customer_id' => $customer->id, 'sales_invoice_id' => $sii->sales_invoice_id,
            'refund_method' => 'credit_memo',
            'items' => [['sales_invoice_item_id' => $sii->id, 'item_id' => $item->id, 'qty_unit' => 1]],
        ])->assertRedirect()->assertSessionHasNoErrors();
        $this->assertSame('19.0000', app(StockService::class)->balance($item->id));
        $credit = \App\Models\CustomerCredit::where('customer_id', $customer->id)->firstOrFail();
        $this->assertSame('10000.00', (string) $credit->available_amount);
        $this->assertSame('10000.00', (string) \App\Models\SalesReturn::firstOrFail()->grand_total);
        $tb = app(\App\Services\ReportService::class)->trialBalance('2026-01-01', '2026-01-31');
        $this->assertTrue($tb['balanced'], 'Trial balance harus seimbang setelah retur credit memo');
    }

    public function test_dp_settlement_journal_balanced(): void
    {
        $customer = Customer::firstOrFail();
        $item = Item::where('code', 'ITM001')->firstOrFail();
        $this->actingAs($this->user)->post('/sales/order-payments', [
            'transaction_date' => '2026-01-01', 'customer_id' => $customer->id, 'method' => 'cash', 'amount' => 15000,
        ])->assertRedirect()->assertSessionHasNoErrors();
        $this->actingAs($this->user)->post('/sales/invoices', [
            'transaction_date' => '2026-01-02', 'customer_id' => $customer->id, 'channel' => 'backoffice',
            'items' => [['item_id' => $item->id, 'qty_unit' => 2, 'unit_price' => 10000]],
        ])->assertRedirect()->assertSessionHasNoErrors();
        $tb = app(\App\Services\ReportService::class)->trialBalance('2026-01-01', '2026-01-31');
        $this->assertTrue($tb['balanced'], 'Trial balance harus seimbang setelah settlement DP');
        $inv = \App\Models\SalesInvoice::firstOrFail()->fresh();
        $this->assertSame('15000.00', (string) $inv->dp_applied_amount);
        $this->assertSame('5000.00', (string) $inv->outstanding);
    }

    public function test_pos_sale_and_reprint_no_double(): void
    {
        $item = Item::where('code', 'ITM001')->firstOrFail();
        $this->actingAs($this->user)->post('/sales/invoices', [
            'transaction_date' => '2026-01-02', 'channel' => 'pos',
            'payments' => [['method' => 'cash', 'amount' => 10000]],
            'items' => [['item_id' => $item->id, 'qty_unit' => 1, 'unit_price' => 10000]],
            'idempotency_key' => 'pos-test-1',
        ])->assertRedirect();
        $count1 = \App\Models\SalesInvoice::count();
        $inv = \App\Models\SalesInvoice::firstOrFail();
        $this->actingAs($this->user)->get('/sales/invoices/' . $inv->id . '/receipt')->assertOk();
        $this->assertSame($count1, \App\Models\SalesInvoice::count());
        $this->assertSame('pos', $inv->channel);
    }

    public function test_pos_quote_matches_stored_invoice_totals(): void
    {
        $item = Item::where('code', 'ITM001')->firstOrFail();
        $payload = [
            'transaction_date' => '2026-01-02',
            'tax_code' => 'PPN11',
            'items' => [['item_id' => $item->id, 'qty_unit' => 2, 'unit_price' => 10000, 'discount_percent' => 10]],
        ];
        $res = $this->actingAs($this->user)->postJson('/sales/pos/quote', $payload)->assertOk();
        $this->assertSame('20000.00', $res->json('subtotal'));
        $this->assertSame('2000.00', $res->json('discount_amount'));
        $this->assertSame('1980.00', $res->json('tax_amount'));
        $this->assertSame('19980.00', $res->json('grand_total'));
        $this->assertSame('19980.00', $res->json('lines.0.line_total'));

        $this->actingAs($this->user)->post('/sales/invoices', $payload + [
            'channel' => 'pos',
            'idempotency_key' => 'pos-quote-match-1',
            'payments' => [['method' => 'cash', 'amount' => 19980]],
        ])->assertRedirect()->assertSessionHasNoErrors();

        $inv = \App\Models\SalesInvoice::firstOrFail();
        $this->assertSame('19980.00', (string) $inv->grand_total);
        $this->assertSame('1980.00', (string) $inv->tax_amount);
        $this->assertSame('2000.00', (string) $inv->discount_amount);
        $this->assertSame('19980.00', (string) $inv->paid_amount);
        $this->assertSame('0.00', (string) $inv->outstanding);
    }

    public function test_kasir_login_lands_on_pos_and_permissions_are_limited(): void
    {
        $this->post('/login', ['email' => 'kasir@ipos.local', 'password' => 'password123'])->assertRedirect('/sales/pos');
        $this->assertAuthenticated();

        $this->get('/sales/pos')->assertOk();
        $this->get('/sales/invoices')->assertOk();
        $this->get('/dashboard')->assertRedirect('/sales/pos');
        $this->get('/settings')->assertForbidden();
        $this->get('/accounting/journals')->assertForbidden();
        $this->get('/reports/sales')->assertForbidden();
        $this->get('/purchases/invoices')->assertForbidden();

        $item = Item::where('code', 'ITM001')->firstOrFail();
        $payload = [
            'transaction_date' => '2026-01-02',
            'channel' => 'pos',
            'tax_code' => 'PPN11',
            'idempotency_key' => 'pos-kasir-idem-1',
            'payments' => [['method' => 'cash', 'amount' => 11100]],
            'items' => [['item_id' => $item->id, 'qty_unit' => 1, 'unit_price' => 10000]],
        ];
        $this->postJson('/sales/pos/quote', ['transaction_date' => '2026-01-02', 'tax_code' => 'PPN11', 'items' => [['item_id' => $item->id, 'qty_unit' => 1, 'unit_price' => 10000]]])
            ->assertOk()->assertJsonPath('grand_total', '11100.00');
        $this->post('/sales/invoices', $payload)->assertRedirect()->assertSessionHasNoErrors();
        $this->post('/sales/invoices', $payload)->assertRedirect();
        $this->assertSame(1, \App\Models\SalesInvoice::where('channel', 'pos')->count());
        $inv = \App\Models\SalesInvoice::where('channel', 'pos')->firstOrFail();
        $this->assertSame(\App\Models\User::where('email', 'kasir@ipos.local')->value('id'), (int) $inv->created_by);
        $this->assertSame('0.00', (string) $inv->outstanding);
    }
}
