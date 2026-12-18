<?php
namespace Tests\Feature\Sales;

use App\Models\Customer;
use App\Models\Item;
use App\Models\SalesInvoice;
use App\Models\SalesInvoiceSalesperson;
use App\Models\SalesOrder;
use App\Models\SalesOrderSalesperson;
use App\Models\Salesperson;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Tests\TestCase;

class SalespersonSlotTest extends TestCase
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
        app(\App\Services\StockService::class)->stockIn($this->item, null, '100', '1000', 'TestIn', 1, '2026-01-01 00:00:00');
        Salesperson::updateOrCreate(['code' => 'SP1'], ['name' => 'Sales Satu', 'is_active' => true]);
        Salesperson::updateOrCreate(['code' => 'SP2'], ['name' => 'Sales Dua', 'is_active' => true]);
    }

    private function sp(string $code): int
    {
        return (int) Salesperson::where('code', $code)->firstOrFail()->id;
    }

    public function test_invoice_keyed_salesperson_slots_are_preserved(): void
    {
        $sp1 = $this->sp('SP1');
        $sp2 = $this->sp('SP2');

        $this->actingAs($this->admin)->post('/sales/invoices', [
            'transaction_date' => '2026-01-03', 'customer_id' => $this->customer->id, 'channel' => 'backoffice',
            'salesperson_ids' => [2 => $sp1, 4 => $sp2],
            'items' => [['item_id' => $this->item->id, 'qty_unit' => 1, 'unit_price' => 10000]],
        ])->assertRedirect()->assertSessionHasNoErrors();

        $invoice = SalesInvoice::firstOrFail();
        $slots = SalesInvoiceSalesperson::where('sales_invoice_id', $invoice->id)
            ->orderBy('slot')->pluck('slot', 'salesperson_id')->all();
        $this->assertSame([$sp1 => 2, $sp2 => 4], $slots);
    }

    public function test_invoice_list_salesperson_slots_remain_sequential(): void
    {
        $sp1 = $this->sp('SP1');
        $sp2 = $this->sp('SP2');

        $this->actingAs($this->admin)->post('/sales/invoices', [
            'transaction_date' => '2026-01-03', 'customer_id' => $this->customer->id, 'channel' => 'backoffice',
            'salesperson_ids' => [$sp1, $sp2],
            'items' => [['item_id' => $this->item->id, 'qty_unit' => 1, 'unit_price' => 10000]],
        ])->assertRedirect()->assertSessionHasNoErrors();

        $invoice = SalesInvoice::firstOrFail();
        $slots = SalesInvoiceSalesperson::where('sales_invoice_id', $invoice->id)
            ->orderBy('slot')->pluck('slot', 'salesperson_id')->all();
        $this->assertSame([$sp1 => 1, $sp2 => 2], $slots);
    }

    public function test_invoice_rejects_keyed_slot_out_of_range(): void
    {
        $this->actingAs($this->admin)->post('/sales/invoices', [
            'transaction_date' => '2026-01-03', 'customer_id' => $this->customer->id, 'channel' => 'backoffice',
            'salesperson_ids' => [5 => $this->sp('SP1')],
            'items' => [['item_id' => $this->item->id, 'qty_unit' => 1, 'unit_price' => 10000]],
        ])->assertSessionHasErrors('salesperson_ids');

        $this->assertDatabaseCount('sales_invoices', 0);
        $this->assertDatabaseCount('sales_invoice_salespeople', 0);
    }

    public function test_order_keyed_salesperson_slots_are_preserved(): void
    {
        $sp1 = $this->sp('SP1');

        $this->actingAs($this->admin)->post('/sales/orders', [
            'transaction_date' => '2026-01-02', 'customer_id' => $this->customer->id,
            'salesperson_ids' => [3 => $sp1],
            'items' => [['item_id' => $this->item->id, 'qty_unit' => 1, 'unit_price' => 10000]],
        ])->assertRedirect()->assertSessionHasNoErrors();

        $order = SalesOrder::firstOrFail();
        $this->assertSame(3, (int) SalesOrderSalesperson::where('sales_order_id', $order->id)->where('salesperson_id', $sp1)->value('slot'));
    }

    public function test_order_rejects_keyed_slot_out_of_range(): void
    {
        $this->actingAs($this->admin)->post('/sales/orders', [
            'transaction_date' => '2026-01-02', 'customer_id' => $this->customer->id,
            'salesperson_ids' => [5 => $this->sp('SP1')],
            'items' => [['item_id' => $this->item->id, 'qty_unit' => 1, 'unit_price' => 10000]],
        ])->assertSessionHasErrors('salesperson_ids');

        $this->assertDatabaseCount('sales_orders', 0);
    }
}
