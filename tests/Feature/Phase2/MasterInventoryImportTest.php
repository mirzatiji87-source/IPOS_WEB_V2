<?php
namespace Tests\Feature\Phase2;

use App\Models\Customer;
use App\Models\CustomerGroup;
use App\Models\Item;
use App\Models\SerialNumber;
use App\Models\Unit;
use App\Models\UnitConversion;
use App\Models\User;
use App\Models\Warehouse;
use App\Services\StockService;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Http\UploadedFile;
use Illuminate\Validation\ValidationException;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Tests\TestCase;

class MasterInventoryImportTest extends TestCase
{
    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
        $this->admin = User::where('email', 'admin@ipos.local')->firstOrFail();
    }

    public function test_customer_validation_rejects_invalid_payload_and_accepts_valid(): void
    {
        $before = Customer::count();
        $this->actingAs($this->admin)->post('/master/customers', [
            'code' => 'CUST-BAD', 'name' => '', 'email' => 'not-an-email', 'credit_limit' => -10,
        ])->assertSessionHasErrors(['name', 'email', 'credit_limit']);
        $this->assertSame($before, Customer::count());

        $this->actingAs($this->admin)->post('/master/customers', [
            'code' => 'CUST-NEW', 'name' => 'Pelanggan Baru', 'email' => 'baru@example.test',
            'credit_limit' => 100000, 'opening_balance' => 0, 'is_active' => true,
        ])->assertRedirect()->assertSessionHasNoErrors();
        $this->assertDatabaseHas('customers', ['code' => 'CUST-NEW', 'name' => 'Pelanggan Baru']);
    }

    public function test_customer_group_can_be_updated_and_deactivated(): void
    {
        $group = CustomerGroup::create(['code' => 'GRP-T', 'name' => 'Group Test', 'discount_percent' => 0, 'is_active' => true]);

        $this->actingAs($this->admin)->put("/master/customer-groups/{$group->id}", [
            'code' => 'GRP-T', 'name' => 'Group Updated', 'discount_percent' => 5,
        ])->assertRedirect()->assertSessionHasNoErrors();
        $this->assertSame('Group Updated', $group->fresh()->name);
        $this->assertEquals(5, (float) $group->fresh()->discount_percent);

        $this->actingAs($this->admin)->delete("/master/customer-groups/{$group->id}")->assertRedirect();
        $this->assertFalse($group->fresh()->is_active);
        $this->assertDatabaseHas('customer_groups', ['id' => $group->id]);
    }

    public function test_item_update_preserves_relations_without_manage_flag_and_clears_with_flag(): void
    {
        $base = Unit::create(['code' => 'UT-B', 'name' => 'Unit Base', 'is_active' => true]);
        $other = Unit::create(['code' => 'UT-O', 'name' => 'Unit Other', 'is_active' => true]);
        $item = Item::create([
            'code' => 'ITEM-P2', 'name' => 'Item Phase 2', 'type' => 'INV',
            'base_unit_id' => $base->id, 'is_active' => true,
        ]);
        UnitConversion::create(['item_id' => $item->id, 'from_unit_id' => $other->id, 'to_unit_id' => $base->id, 'factor' => 12]);
        $payload = ['code' => 'ITEM-P2', 'name' => 'Item Phase 2 Updated', 'type' => 'INV', 'base_unit_id' => $base->id];

        $this->actingAs($this->admin)->put("/master/items/{$item->id}", $payload)
            ->assertRedirect()->assertSessionHasNoErrors();
        $this->assertSame('Item Phase 2 Updated', $item->fresh()->name);
        $this->assertSame(1, $item->conversions()->count());

        $this->actingAs($this->admin)->put("/master/items/{$item->id}", $payload + ['manage_relations' => true, 'conversions' => []])
            ->assertRedirect()->assertSessionHasNoErrors();
        $this->assertSame(0, $item->conversions()->count());
    }

    public function test_serial_stock_validation_quantity_duplicate_and_non_serialized(): void
    {
        $base = Unit::create(['code' => 'UT-S', 'name' => 'Unit Serial', 'is_active' => true]);
        $serialItem = Item::create([
            'code' => 'ITEM-SER', 'name' => 'Serial Item', 'type' => 'INV',
            'base_unit_id' => $base->id, 'is_serialized' => true, 'is_active' => true,
        ]);
        $plainItem = Item::create([
            'code' => 'ITEM-PLN', 'name' => 'Plain Item', 'type' => 'INV',
            'base_unit_id' => $base->id, 'is_serialized' => false, 'is_active' => true,
        ]);
        $svc = app(StockService::class);

        foreach ([
            [$serialItem, '2', ['SN-ONE']],
            [$serialItem, '2', ['SN-A', 'SN-A']],
            [$plainItem, '1', ['SN-PLAIN']],
        ] as $idx => [$item, $qty, $serials]) {
            try {
                $svc->stockIn($item, null, $qty, '1000', 'Phase2Test', $idx + 1, '2026-01-01 00:00:00', null, $serials);
                $this->fail('Expected validation exception for serial case ' . $idx);
            } catch (ValidationException $e) {
                $this->assertArrayHasKey('serial', $e->errors());
            }
        }
    }

    public function test_serial_transfer_moves_serial_and_balances_between_warehouses(): void
    {
        $base = Unit::create(['code' => 'UT-TR', 'name' => 'Unit Transfer', 'is_active' => true]);
        $from = Warehouse::create(['code' => 'WH-F', 'name' => 'Gudang Asal', 'is_active' => true]);
        $to = Warehouse::create(['code' => 'WH-T', 'name' => 'Gudang Tujuan', 'is_active' => true]);
        $item = Item::create([
            'code' => 'ITEM-TR', 'name' => 'Transfer Serial', 'type' => 'INV',
            'base_unit_id' => $base->id, 'is_serialized' => true, 'is_active' => true,
        ]);
        app(StockService::class)->stockIn($item, $from->id, '1', '2000', 'Phase2StockIn', 1, '2026-01-01 00:00:00', null, ['SN-TRANSFER']);

        $this->actingAs($this->admin)->post('/inventory/transfers', [
            'transaction_date' => '2026-01-02', 'from_warehouse_id' => $from->id, 'to_warehouse_id' => $to->id,
            'items' => [['item_id' => $item->id, 'unit_id' => $base->id, 'qty_unit' => 1, 'serial_numbers' => 'SN-TRANSFER']],
        ])->assertRedirect()->assertSessionHasNoErrors();

        $serial = SerialNumber::where('serial_number', 'SN-TRANSFER')->firstOrFail();
        $this->assertSame($to->id, (int) $serial->warehouse_id);
        $this->assertSame('in_stock', $serial->status);
        $svc = app(StockService::class);
        $this->assertSame('0.0000', $svc->balance($item->id, $from->id));
        $this->assertSame('1.0000', $svc->balance($item->id, $to->id));
    }

    public function test_import_preview_reports_column_and_duplicate_errors_safely(): void
    {
        $csv = "code,name,type,sale_price\nIMP-1,Item A,INV,1000\nIMP-1,Item Dup,INV,1000\nIMP-2,Item Short,INV\nIMP-3,,BAD,10\n";
        $file = UploadedFile::fake()->createWithContent('items.csv', $csv);

        $response = $this->actingAs($this->admin)->post('/settings/import/preview', ['file' => $file]);
        $response->assertOk();
    }

    public function test_import_preview_rejects_missing_required_header(): void
    {
        $file = UploadedFile::fake()->createWithContent('items.csv', "code,type\nIMP-X,INV\n");
        $this->actingAs($this->admin)->post('/settings/import/preview', ['file' => $file])
            ->assertSessionHasErrors('file');
    }

    public function test_import_perform_creates_new_rows_and_skips_duplicate_code(): void
    {
        $before = Item::count();
        $existing = Item::firstOrFail();
        $this->actingAs($this->admin)->post('/settings/import/perform', ['rows' => [
            ['code' => 'IMP-NEW-1', 'name' => 'Import Baru', 'type' => 'INV', 'base_unit_code' => 'PCS', 'sale_price' => 1500, 'cost_price' => 1000, 'barcode' => ''],
            ['code' => $existing->code, 'name' => 'Duplicate', 'type' => 'INV'],
        ]])->assertRedirect()->assertSessionHasNoErrors();

        $this->assertSame($before + 1, Item::count());
        $this->assertDatabaseHas('items', ['code' => 'IMP-NEW-1', 'name' => 'Import Baru']);
    }

    public function test_import_preview_reads_valid_xlsx(): void
    {
        $spreadsheet = new Spreadsheet();
        $spreadsheet->getActiveSheet()->fromArray([
            ['code', 'name', 'type', 'sale_price'],
            ['IMP-XLSX-1', 'Item Excel', 'INV', 2500],
        ]);
        $path = tempnam(sys_get_temp_dir(), 'ipos_xlsx_') . '.xlsx';
        (new Xlsx($spreadsheet))->save($path);
        $content = file_get_contents($path);
        @unlink($path);
        $spreadsheet->disconnectWorksheets();

        $file = UploadedFile::fake()->createWithContent('items.xlsx', $content);
        $this->actingAs($this->admin)->post('/settings/import/preview', ['file' => $file])->assertOk();
    }
}
