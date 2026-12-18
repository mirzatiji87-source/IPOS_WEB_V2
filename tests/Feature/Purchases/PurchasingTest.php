<?php
namespace Tests\Feature\Purchases;

use App\Models\Item;
use App\Models\Supplier;
use App\Services\StockService;
use Database\Seeders\DatabaseSeeder;
use Tests\TestCase;

class PurchasingTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
        $this->user = \App\Models\User::where('email', 'admin@ipos.local')->firstOrFail();
    }
    private $user;

    public function test_po_does_not_add_stock(): void
    {
        $supplier = Supplier::firstOrFail();
        $item = Item::where('code', 'ITM001')->firstOrFail();
        $before = app(StockService::class)->balance($item->id);
        $this->actingAs($this->user)->post('/purchases/orders', [
            'transaction_date' => '2026-01-01', 'supplier_id' => $supplier->id,
            'items' => [['item_id' => $item->id, 'qty_unit' => 5, 'unit_price' => 7000]],
        ])->assertRedirect();
        $this->assertSame($before, app(StockService::class)->balance($item->id));
        $this->assertDatabaseHas('purchase_orders', ['supplier_id' => $supplier->id]);
    }

    public function test_purchase_from_po_requires_po_item_link_and_derives_po(): void
    {
        $supplier = Supplier::firstOrFail();
        $item = Item::where('code', 'ITM001')->firstOrFail();
        $this->actingAs($this->user)->post('/purchases/orders', [
            'transaction_date' => '2026-01-01', 'supplier_id' => $supplier->id,
            'items' => [['item_id' => $item->id, 'qty_unit' => 5, 'unit_price' => 7000]],
        ])->assertRedirect();
        $po = \App\Models\PurchaseOrder::firstOrFail();
        $poi = $po->items()->firstOrFail();

        $this->actingAs($this->user)->post('/purchases/invoices', [
            'transaction_date' => '2026-01-02', 'supplier_id' => $supplier->id, 'purchase_order_id' => $po->id,
            'items' => [['item_id' => $item->id, 'qty_unit' => 2, 'unit_price' => 7000]],
        ])->assertSessionHasErrors('items');
        $this->assertDatabaseCount('purchases', 0);

        $this->actingAs($this->user)->post('/purchases/invoices', [
            'transaction_date' => '2026-01-02', 'supplier_id' => $supplier->id,
            'items' => [['purchase_order_item_id' => $poi->id, 'item_id' => $item->id, 'qty_unit' => 5, 'unit_price' => 7000]],
        ])->assertRedirect()->assertSessionHasNoErrors();
        $purchase = \App\Models\Purchase::firstOrFail();
        $this->assertSame((int) $po->id, (int) $purchase->purchase_order_id);
        $this->assertSame('5.0000', (string) $poi->fresh()->received_qty_base);
        $this->assertSame('fulfilled', $po->fresh()->status);
    }

    public function test_purchase_posts_stock_and_ap(): void
    {
        $supplier = Supplier::firstOrFail();
        $item = Item::where('code', 'ITM001')->firstOrFail();
        $this->actingAs($this->user)->post('/purchases/invoices', [
            'transaction_date' => '2026-01-01', 'supplier_id' => $supplier->id, 'warehouse_id' => null,
            'items' => [['item_id' => $item->id, 'qty_unit' => 10, 'unit_price' => 7000]],
        ])->assertRedirect();
        $this->assertSame('10.0000', app(StockService::class)->balance($item->id));
        $this->assertDatabaseHas('purchases', ['supplier_id' => $supplier->id, 'grand_total' => '70000.00']);
        // price history traceable
        $this->actingAs($this->user)->get('/purchases/price-history?item_id=' . $item->id)->assertOk();
    }

    public function test_supplier_payment_reduces_ap(): void
    {
        $supplier = Supplier::firstOrFail();
        $item = Item::where('code', 'ITM001')->firstOrFail();
        $this->actingAs($this->user)->post('/purchases/invoices', [
            'transaction_date' => '2026-01-01', 'supplier_id' => $supplier->id,
            'items' => [['item_id' => $item->id, 'qty_unit' => 10, 'unit_price' => 7000]],
        ]);
        $purchase = \App\Models\Purchase::firstOrFail();
        $this->actingAs($this->user)->post('/purchases/supplier-payments', [
            'transaction_date' => '2026-01-05', 'supplier_id' => $supplier->id, 'method' => 'cash', 'amount' => 30000,
        ])->assertRedirect();
        $purchase->refresh();
        $this->assertSame('30000.00', (string) $purchase->paid_amount);
        $this->assertSame('40000.00', $purchase->outstanding());
    }

    public function test_dp_does_not_reduce_goods_value(): void
    {
        $supplier = Supplier::firstOrFail();
        $item = Item::where('code', 'ITM001')->firstOrFail();
        $this->actingAs($this->user)->post('/purchases/orders', [
            'transaction_date' => '2026-01-01', 'supplier_id' => $supplier->id,
            'items' => [['item_id' => $item->id, 'qty_unit' => 10, 'unit_price' => 7000]],
        ]);
        $po = \App\Models\PurchaseOrder::firstOrFail();
        $this->actingAs($this->user)->post('/purchases/supplier-payments', [
            'transaction_date' => '2026-01-02', 'supplier_id' => $supplier->id, 'purchase_order_id' => $po->id, 'method' => 'cash', 'amount' => 20000,
        ])->assertRedirect();
        $po->refresh();
        $this->assertSame('70000.00', (string) $po->grand_total);
    }

    public function test_purchase_return_requires_purchase_item_link_and_derives_purchase(): void
    {
        $supplier = Supplier::firstOrFail();
        $item = Item::where('code', 'ITM001')->firstOrFail();
        $this->actingAs($this->user)->post('/purchases/invoices', [
            'transaction_date' => '2026-01-01', 'supplier_id' => $supplier->id,
            'items' => [['item_id' => $item->id, 'qty_unit' => 2, 'unit_price' => 7000]],
        ])->assertRedirect();
        $pi = \App\Models\PurchaseItem::firstOrFail();
        $this->actingAs($this->user)->post('/purchases/returns', [
            'transaction_date' => '2026-01-03', 'supplier_id' => $supplier->id, 'purchase_id' => $pi->purchase_id,
            'items' => [['item_id' => $item->id, 'qty_unit' => 1]],
        ])->assertSessionHasErrors('items');
        $this->assertDatabaseCount('purchase_returns', 0);
        $this->actingAs($this->user)->post('/purchases/returns', [
            'transaction_date' => '2026-01-03', 'supplier_id' => $supplier->id,
            'items' => [['purchase_item_id' => $pi->id, 'item_id' => $item->id, 'qty_unit' => 1]],
        ])->assertRedirect()->assertSessionHasNoErrors();
        $ret = \App\Models\PurchaseReturn::firstOrFail();
        $this->assertSame((int) $pi->purchase_id, (int) $ret->purchase_id);
        $this->assertSame('1.0000', (string) $pi->fresh()->returned_qty_base);
    }

    public function test_purchase_return_over_qty_rejected(): void
    {
        $supplier = Supplier::firstOrFail();
        $item = Item::where('code', 'ITM001')->firstOrFail();
        $this->actingAs($this->user)->post('/purchases/invoices', [
            'transaction_date' => '2026-01-01', 'supplier_id' => $supplier->id,
            'items' => [['item_id' => $item->id, 'qty_unit' => 2, 'unit_price' => 7000]],
        ]);
        $pi = \App\Models\PurchaseItem::firstOrFail();
        $this->actingAs($this->user)->post('/purchases/returns', [
            'transaction_date' => '2026-01-03', 'supplier_id' => $supplier->id, 'purchase_id' => $pi->purchase_id,
            'items' => [['purchase_item_id' => $pi->id, 'item_id' => $item->id, 'qty_unit' => 5]],
        ])->assertSessionHasErrors('items');
    }
}
