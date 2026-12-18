<?php
namespace Tests\Feature\Purchases;

use App\Models\Item;
use App\Models\Purchase;
use App\Models\PurchaseReturn;
use App\Models\SerialNumber;
use App\Models\Supplier;
use App\Models\User;
use App\Models\Warehouse;
use App\Services\StockService;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class PurchaseReturnSerialTest extends TestCase
{
    private User $admin;
    private Item $item;
    private Supplier $supplier;
    private Warehouse $warehouse;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
        $this->admin = User::where('email', 'admin@ipos.local')->firstOrFail();
        $this->item = Item::where('code', 'ITM001')->firstOrFail();
        $this->item->update(['is_serialized' => true]);
        $this->supplier = Supplier::firstOrFail();
        $this->warehouse = Warehouse::where('code', 'WH01')->firstOrFail();
    }

    private function purchaseSerials(string $serials): Purchase
    {
        $qty = count(explode(',', $serials));
        $this->actingAs($this->admin)->post('/purchases/invoices', [
            'transaction_date' => '2026-01-01',
            'supplier_id' => $this->supplier->id,
            'warehouse_id' => $this->warehouse->id,
            'items' => [['item_id' => $this->item->id, 'qty_unit' => $qty, 'unit_price' => 7000, 'serial_numbers' => $serials]],
        ])->assertRedirect()->assertSessionHasNoErrors();
        return Purchase::latest('id')->firstOrFail();
    }

    private function returnPayload(Purchase $purchase, string $serials, int $qty): array
    {
        $pi = $purchase->items()->firstOrFail();
        return [
            'transaction_date' => '2026-01-03',
            'supplier_id' => $this->supplier->id,
            'purchase_id' => $purchase->id,
            'items' => [[
                'purchase_item_id' => $pi->id,
                'item_id' => $this->item->id,
                'qty_unit' => $qty,
                'serial_numbers' => $serials,
            ]],
        ];
    }

    public function test_valid_purchase_return_marks_serial_returned_and_reduces_stock(): void
    {
        $purchase = $this->purchaseSerials('SN-P1,SN-P2,SN-P3');
        $this->actingAs($this->admin)->post('/purchases/returns', $this->returnPayload($purchase, 'SN-P1', 1))
            ->assertRedirect()->assertSessionHasNoErrors();

        $serial = SerialNumber::where('item_id', $this->item->id)->where('serial_number', 'SN-P1')->firstOrFail();
        $this->assertSame('returned', $serial->status);
        $this->assertNull($serial->warehouse_id);
        $this->assertSame('in_stock', SerialNumber::where('serial_number', 'SN-P2')->firstOrFail()->status);
        $this->assertSame('2.0000', app(StockService::class)->balance($this->item->id));
        $this->assertSame('1.0000', (string) $purchase->items()->firstOrFail()->returned_qty_base);
        $this->assertDatabaseCount('purchase_returns', 1);
        $this->assertDatabaseHas('serial_movements', [
            'serial_number_id' => $serial->id, 'from_status' => 'in_stock', 'to_status' => 'returned', 'source_type' => 'PurchaseReturn',
        ]);
    }

    public function test_purchase_return_rejects_duplicate_wrong_count_and_foreign_serials(): void
    {
        $purchase1 = $this->purchaseSerials('SN-P1,SN-P2');
        $purchase2 = $this->purchaseSerials('SN-Q1');
        $pi1 = $purchase1->items()->firstOrFail();

        $this->actingAs($this->admin)->post('/purchases/returns', $this->returnPayload($purchase1, 'SN-P1,SN-P1', 2))
            ->assertSessionHasErrors('serial');
        $this->actingAs($this->admin)->post('/purchases/returns', $this->returnPayload($purchase1, 'SN-P1', 2))
            ->assertSessionHasErrors('serial');
        $this->actingAs($this->admin)->post('/purchases/returns', $this->returnPayload($purchase1, 'SN-Q1', 1))
            ->assertSessionHasErrors('serial');

        $this->assertDatabaseCount('purchase_returns', 0);
        $this->assertSame('0.0000', (string) $pi1->fresh()->returned_qty_base);
        $this->assertSame('3.0000', app(StockService::class)->balance($this->item->id));
        $this->assertSame('in_stock', SerialNumber::where('serial_number', 'SN-Q1')->firstOrFail()->status);
        $this->assertSame((int) $purchase2->id, (int) SerialNumber::where('serial_number', 'SN-Q1')->firstOrFail()->source_id);

        try {
            app(StockService::class)->stockOut(
                $this->item, $this->warehouse->id, '1', 'PurchaseReturn', 999, '2026-01-03 00:00:00',
                'test-foreign-purchase-serial', ['SN-Q1'], $this->admin->id,
                ['serial_source_type' => 'Purchase', 'serial_source_id' => $purchase1->id, 'serial_status' => 'returned']
            );
            $this->fail('Serial dari dokumen pembelian lain seharusnya ditolak StockService.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('serial', $e->errors());
        }
        $this->assertSame('in_stock', SerialNumber::where('serial_number', 'SN-Q1')->firstOrFail()->status);
        $this->assertSame('3.0000', app(StockService::class)->balance($this->item->id));
    }

    public function test_standalone_purchase_return_of_serialized_item_is_rejected(): void
    {
        $this->purchaseSerials('SN-P1,SN-P2');

        $this->actingAs($this->admin)->post('/purchases/returns', [
            'transaction_date' => '2026-01-03',
            'supplier_id' => $this->supplier->id,
            'items' => [['item_id' => $this->item->id, 'qty_unit' => 1, 'serial_numbers' => 'SN-P1']],
        ])->assertSessionHasErrors('items');

        $this->assertDatabaseCount('purchase_returns', 0);
        $this->assertSame('in_stock', SerialNumber::where('serial_number', 'SN-P1')->firstOrFail()->status);
        $this->assertSame('2.0000', app(StockService::class)->balance($this->item->id));
    }
}
