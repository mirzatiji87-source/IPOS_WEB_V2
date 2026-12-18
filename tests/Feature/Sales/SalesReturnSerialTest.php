<?php
namespace Tests\Feature\Sales;

use App\Models\Customer;
use App\Models\Item;
use App\Models\Purchase;
use App\Models\SalesInvoice;
use App\Models\SerialMovement;
use App\Models\SerialNumber;
use App\Models\Supplier;
use App\Models\User;
use App\Models\Warehouse;
use App\Services\StockService;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class SalesReturnSerialTest extends TestCase
{
    private User $admin;
    private Item $item;
    private Supplier $supplier;
    private Customer $customer;
    private Warehouse $warehouse;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
        $this->admin = User::where('email', 'admin@ipos.local')->firstOrFail();
        $this->item = Item::where('code', 'ITM001')->firstOrFail();
        $this->item->update(['is_serialized' => true]);
        $this->supplier = Supplier::firstOrFail();
        $this->customer = Customer::firstOrFail();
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

    private function sellSerials(string $serials): SalesInvoice
    {
        $qty = count(explode(',', $serials));
        $this->actingAs($this->admin)->post('/sales/invoices', [
            'transaction_date' => '2026-01-02',
            'customer_id' => $this->customer->id,
            'channel' => 'backoffice',
            'warehouse_id' => $this->warehouse->id,
            'items' => [['item_id' => $this->item->id, 'qty_unit' => $qty, 'unit_price' => 10000, 'serial_numbers' => $serials]],
        ])->assertRedirect()->assertSessionHasNoErrors();
        return SalesInvoice::latest('id')->firstOrFail();
    }

    private function returnPayload(SalesInvoice $invoice, string $serials, int $qty): array
    {
        $sii = $invoice->items()->firstOrFail();
        return [
            'transaction_date' => '2026-01-04',
            'customer_id' => $this->customer->id,
            'sales_invoice_id' => $invoice->id,
            'refund_method' => 'credit_memo',
            'items' => [[
                'sales_invoice_item_id' => $sii->id,
                'item_id' => $this->item->id,
                'qty_unit' => $qty,
                'serial_numbers' => $serials,
            ]],
        ];
    }

    public function test_valid_return_from_invoice_restores_serial_and_clears_sale_link(): void
    {
        $this->purchaseSerials('SN-A1,SN-A2');
        $invoice = $this->sellSerials('SN-A1');
        $payload = $this->returnPayload($invoice, 'SN-A1', 1);

        $this->actingAs($this->admin)->post('/sales/returns', $payload)
            ->assertRedirect()->assertSessionHasNoErrors();

        $serial = SerialNumber::where('item_id', $this->item->id)->where('serial_number', 'SN-A1')->firstOrFail();
        $this->assertSame('in_stock', $serial->status);
        $this->assertSame((int) $this->warehouse->id, (int) $serial->warehouse_id);
        $this->assertNull($serial->sold_type);
        $this->assertNull($serial->sold_id);
        $serialB = SerialNumber::where('item_id', $this->item->id)->where('serial_number', 'SN-A2')->firstOrFail();
        $this->assertSame('in_stock', $serialB->status);
        $this->assertSame('2.0000', app(StockService::class)->balance($this->item->id));
        $this->assertSame('1.0000', (string) $invoice->items()->firstOrFail()->returned_qty_base);
        $this->assertDatabaseHas('serial_movements', [
            'serial_number_id' => $serial->id, 'from_status' => 'sold', 'to_status' => 'in_stock', 'source_type' => 'SalesReturn',
        ]);
    }

    public function test_duplicate_count_mismatch_and_unrelated_serials_are_rejected_without_side_effects(): void
    {
        $this->purchaseSerials('SN-A1,SN-A2,SN-B1');
        $inv1 = $this->sellSerials('SN-A1,SN-A2');
        $inv2 = $this->sellSerials('SN-B1');
        $sii1 = $inv1->items()->firstOrFail();

        $this->actingAs($this->admin)->post('/sales/returns', $this->returnPayload($inv1, 'SN-A1,SN-A1', 2))
            ->assertSessionHasErrors('serial');
        $this->actingAs($this->admin)->post('/sales/returns', $this->returnPayload($inv1, 'SN-A1', 2))
            ->assertSessionHasErrors('serial');
        $this->actingAs($this->admin)->post('/sales/returns', $this->returnPayload($inv1, 'SN-B1', 1))
            ->assertSessionHasErrors('serial');

        $this->assertDatabaseCount('sales_returns', 0);
        $this->assertSame('0.0000', (string) $sii1->fresh()->returned_qty_base);
        $this->assertSame('0.0000', app(StockService::class)->balance($this->item->id));
        $this->assertSame('sold', SerialNumber::where('serial_number', 'SN-A1')->firstOrFail()->status);
        $this->assertSame('sold', SerialNumber::where('serial_number', 'SN-B1')->firstOrFail()->status);
        $b = SerialNumber::where('serial_number', 'SN-B1')->firstOrFail();
        $this->assertSame((int) $inv2->id, (int) $b->sold_id);

        try {
            app(StockService::class)->stockReturn(
                $this->item, $this->warehouse->id, '1', 'SalesReturn', 999, '2026-01-04 00:00:00',
                'test-unrelated-serial', null, '7000', ['SN-B1'], $this->admin->id,
                ['serial_source_type' => 'SalesInvoice', 'serial_source_id' => $inv1->id]
            );
            $this->fail('Serial milik invoice lain seharusnya ditolak StockService.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('serial', $e->errors());
        }
        $this->assertSame('sold', SerialNumber::where('serial_number', 'SN-B1')->firstOrFail()->status);
        $this->assertSame((int) $inv2->id, (int) SerialNumber::where('serial_number', 'SN-B1')->firstOrFail()->sold_id);
    }

    public function test_serial_already_returned_cannot_be_reset_to_stock_twice(): void
    {
        $this->purchaseSerials('SN-A1,SN-A2');
        $invoice = $this->sellSerials('SN-A1,SN-A2');
        $sii = $invoice->items()->firstOrFail();

        $this->actingAs($this->admin)->post('/sales/returns', $this->returnPayload($invoice, 'SN-A1', 1))
            ->assertRedirect()->assertSessionHasNoErrors();
        $this->assertSame('in_stock', SerialNumber::where('serial_number', 'SN-A1')->firstOrFail()->status);
        $this->assertSame('1.0000', app(StockService::class)->balance($this->item->id));

        $this->actingAs($this->admin)->post('/sales/returns', $this->returnPayload($invoice, 'SN-A1', 1))
            ->assertSessionHasErrors('serial');

        $this->assertDatabaseCount('sales_returns', 1);
        $this->assertSame('1.0000', (string) $sii->fresh()->returned_qty_base);
        $this->assertSame('1.0000', app(StockService::class)->balance($this->item->id));
        $this->assertSame('sold', SerialNumber::where('serial_number', 'SN-A2')->firstOrFail()->status);
    }

    public function test_standalone_return_of_serialized_item_is_rejected(): void
    {
        $this->purchaseSerials('SN-A1,SN-A2');

        $this->actingAs($this->admin)->post('/sales/returns', [
            'transaction_date' => '2026-01-04',
            'refund_method' => 'cash',
            'items' => [['item_id' => $this->item->id, 'qty_unit' => 1, 'serial_numbers' => 'SN-A1']],
        ])->assertSessionHasErrors('items');

        $this->assertDatabaseCount('sales_returns', 0);
        $this->assertSame('in_stock', SerialNumber::where('serial_number', 'SN-A1')->firstOrFail()->status);
        $this->assertSame('2.0000', app(StockService::class)->balance($this->item->id));
    }
}
