<?php
namespace Tests\Feature\Inventory;

use App\Models\Item;
use App\Services\StockService;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Validation\ValidationException;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class InventoryTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_fifo_consumes_oldest_layer_first(): void
    {
        $svc = app(StockService::class);
        $item = Item::where('code', 'ITM001')->firstOrFail();
        $svc->stockIn($item, null, '10', '1000', 'TestIn', 1, '2026-01-01 00:00:00');
        $svc->stockIn($item, null, '10', '2000', 'TestIn', 2, '2026-01-02 00:00:00');
        [, $cogs] = $svc->stockOut($item, null, '15', 'TestOut', 1, '2026-01-03 00:00:00');
        // 10*1000 + 5*2000 = 20000
        $this->assertSame('20000.00', $cogs);
        $this->assertSame('5.0000', $svc->balance($item->id));
    }

    public function test_negative_stock_rejected_by_default(): void
    {
        $svc = app(StockService::class);
        $item = Item::where('code', 'ITM001')->firstOrFail();
        $this->expectException(ValidationException::class);
        $svc->stockOut($item, null, '5', 'TestOut', 2, '2026-01-03 00:00:00');
    }

    public function test_service_item_no_stock_movement(): void
    {
        $svc = app(StockService::class);
        $item = Item::where('code', 'SRV001')->firstOrFail();
        [$mov, $cogs] = $svc->stockOut($item, null, '2', 'TestOut', 3, '2026-01-03 00:00:00');
        $this->assertNull($mov);
        $this->assertSame('0.00', $cogs);
    }

    public function test_opening_stock_and_stock_card(): void
    {
        $svc = app(StockService::class);
        $item = Item::where('code', 'ITM001')->firstOrFail();
        $svc->stockIn($item, null, '20', '5000', 'Opening', 1, '2026-01-01 00:00:00');
        $svc->stockOut($item, null, '5', 'TestOut', 1, '2026-01-05 00:00:00');
        $card = $svc->stockCard($item->id, null, '2026-01-01', '2026-01-31');
        $this->assertSame('15.0000', end($card['rows'])['balance']);
    }

    public function test_stock_card_route_without_item_id_uses_first_active_item_and_invalid_id_is_404(): void
    {
        $user = \App\Models\User::where('email', 'admin@ipos.local')->firstOrFail();

        $this->actingAs($user)->get('/inventory/stock-card')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->component('Inventory/StockCard')->where('item.code', 'ITM001'));

        $this->actingAs($user)->get('/inventory/stock-card?item_id=1')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->component('Inventory/StockCard')->where('item.id', 1));

        $this->actingAs($user)->get('/inventory/stock-card?item_id=999999')->assertNotFound();
    }

    public function test_stock_in_out_http(): void
    {
        $user = \App\Models\User::where('email', 'admin@ipos.local')->firstOrFail();
        $item = Item::where('code', 'ITM001')->firstOrFail();
        $this->actingAs($user)->post('/inventory/stock-ins', [
            'transaction_date' => '2026-01-01', 'warehouse_id' => null,
            'items' => [['item_id' => $item->id, 'qty_unit' => 10, 'unit_cost' => 1000]],
        ])->assertRedirect();
        $this->assertSame('10.0000', app(StockService::class)->balance($item->id));
    }

    public function test_stock_in_and_out_http_use_line_unit_conversion(): void
    {
        $user = \App\Models\User::where('email', 'admin@ipos.local')->firstOrFail();
        $item = Item::where('code', 'ITM001')->firstOrFail();
        $dus = \App\Models\Unit::where('code', 'DUS')->firstOrFail();

        $this->actingAs($user)->post('/inventory/stock-ins', [
            'transaction_date' => '2026-01-01', 'warehouse_id' => null,
            'items' => [['item_id' => $item->id, 'unit_id' => $dus->id, 'qty_unit' => 2, 'unit_cost' => 12000]],
        ])->assertRedirect()->assertSessionHasNoErrors();

        $inItem = \App\Models\StockInItem::firstOrFail();
        $this->assertSame('24.0000', (string) $inItem->qty_base);
        $this->assertSame(0, bccomp((string) $inItem->conversion_factor, '12', 6));

        $this->actingAs($user)->post('/inventory/stock-outs', [
            'transaction_date' => '2026-01-02', 'warehouse_id' => null, 'reason' => 'Test',
            'items' => [['item_id' => $item->id, 'unit_id' => $dus->id, 'qty_unit' => 1]],
        ])->assertRedirect()->assertSessionHasNoErrors();

        $outItem = \App\Models\StockOutItem::firstOrFail();
        $this->assertSame('12.0000', (string) $outItem->qty_base);
        $this->assertSame('12.0000', app(StockService::class)->balance($item->id));
    }

    public function test_transfer_balanced(): void
    {
        $svc = app(StockService::class);
        $item = Item::where('code', 'ITM001')->firstOrFail();
        $wh1 = \App\Models\Warehouse::where('code', 'WH01')->firstOrFail();
        $wh2 = \App\Models\Warehouse::where('code', 'WH02')->firstOrFail();
        $svc->stockIn($item, $wh1->id, '10', '1000', 'TestIn', 1, '2026-01-01 00:00:00');
        $user = \App\Models\User::where('email', 'admin@ipos.local')->firstOrFail();
        $this->actingAs($user)->post('/inventory/transfers', [
            'transaction_date' => '2026-01-02', 'from_warehouse_id' => $wh1->id, 'to_warehouse_id' => $wh2->id,
            'items' => [['item_id' => $item->id, 'qty_unit' => 4]],
        ])->assertRedirect();
        $this->assertSame('6.0000', $svc->balance($item->id, $wh1->id));
        $this->assertSame('4.0000', $svc->balance($item->id, $wh2->id));
        $this->assertSame('10.0000', $svc->balance($item->id));
    }
}
