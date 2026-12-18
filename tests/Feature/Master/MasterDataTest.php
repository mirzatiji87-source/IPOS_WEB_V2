<?php
namespace Tests\Feature\Master;

use App\Models\Item;
use App\Services\Money;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class MasterDataTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_unit_conversion_multi_satuan(): void
    {
        $item = Item::where('code', 'ITM001')->firstOrFail();
        $dus = \App\Models\Unit::where('code', 'DUS')->firstOrFail();
        $factor = $item->conversionFactorToBase($dus->id);
        $this->assertSame('12.000000', $factor);
        $base = bcmul('2', $factor, 4);
        $this->assertSame('24.0000', $base);
    }

    public function test_service_item_not_managed_stock(): void
    {
        $svc = Item::where('code', 'SRV001')->firstOrFail();
        $this->assertFalse($svc->managesStock());
    }

    public function test_multi_discount_chain(): void
    {
        // 10+5+2 sequential
        $result = Money::applyPercentChain('100000', ['10', '5', '2']);
        // 100000*0.9=90000, *0.95=85500, *0.98=83790
        $this->assertSame('83790.00', $result);
    }

    public function test_price_level_resolution(): void
    {
        $item = Item::where('code', 'ITM001')->firstOrFail();
        $item->prices()->create(['price' => 8000, 'level' => 'VIP']);
        $this->assertSame('8000.00', $item->resolvePrice(null, '1', 'VIP'));
    }

    public function test_item_crud_via_http(): void
    {
        $user = \App\Models\User::where('email', 'admin@ipos.local')->firstOrFail();
        $this->actingAs($user)->post('/master/brands', ['code' => 'BRDX', 'name' => 'Brand X', 'is_active' => true])
            ->assertRedirect();
        $this->assertDatabaseHas('brands', ['code' => 'BRDX']);
    }

    public function test_kasir_cannot_manage_master_settings(): void
    {
        $kasir = \App\Models\User::where('email', 'kasir@ipos.local')->firstOrFail();
        $this->actingAs($kasir)->post('/master/brands', ['code' => 'BRDY', 'name' => 'Brand Y'])
            ->assertForbidden();
    }

    public function test_supplier_customer_item_create_with_blank_optional_numeric_fields_defaults_to_zero(): void
    {
        $user = \App\Models\User::where('email', 'admin@ipos.local')->firstOrFail();

        $this->actingAs($user)->post('/master/suppliers', [
            'code' => 'SUPX', 'name' => 'Supplier X', 'payment_term_days' => null, 'opening_balance' => null, 'is_active' => true,
        ])->assertRedirect()->assertSessionHasNoErrors();
        $this->assertDatabaseHas('suppliers', ['code' => 'SUPX', 'payment_term_days' => 0, 'opening_balance' => 0]);

        $this->actingAs($user)->post('/master/customers', [
            'code' => 'CUSX', 'name' => 'Customer X', 'opening_balance' => null, 'is_active' => true,
        ])->assertRedirect()->assertSessionHasNoErrors();
        $this->assertDatabaseHas('customers', ['code' => 'CUSX', 'opening_balance' => 0]);

        $this->actingAs($user)->post('/master/items', [
            'code' => 'ITMX', 'name' => 'Item X', 'type' => 'INV', 'min_stock' => null, 'cost_price' => null, 'sale_price' => null,
        ])->assertRedirect()->assertSessionHasNoErrors();
        $this->assertDatabaseHas('items', ['code' => 'ITMX', 'min_stock' => 0, 'cost_price' => 0, 'sale_price' => 0]);
    }

    public function test_item_image_upload_replace_and_keep_existing(): void
    {
        Storage::fake('public');
        $user = \App\Models\User::where('email', 'admin@ipos.local')->firstOrFail();

        $this->actingAs($user)->post('/master/items', [
            'code' => 'ITMIMG', 'name' => 'Item Foto', 'type' => 'INV',
            'image' => UploadedFile::fake()->image('foto1.jpg', 320, 240),
        ])->assertRedirect()->assertSessionHasNoErrors();

        $item = Item::where('code', 'ITMIMG')->firstOrFail();
        $firstPath = $item->image_path;
        $this->assertNotEmpty($firstPath);
        Storage::disk('public')->assertExists($firstPath);

        $this->actingAs($user)->put("/master/items/{$item->id}", [
            'code' => 'ITMIMG', 'name' => 'Item Foto Edit', 'type' => 'INV',
        ])->assertRedirect()->assertSessionHasNoErrors();
        $this->assertSame($firstPath, $item->fresh()->image_path);
        Storage::disk('public')->assertExists($firstPath);

        $this->actingAs($user)->put("/master/items/{$item->id}", [
            'code' => 'ITMIMG', 'name' => 'Item Foto Edit', 'type' => 'INV',
            'image' => UploadedFile::fake()->image('foto2.jpg', 320, 240),
        ])->assertRedirect()->assertSessionHasNoErrors();
        $secondPath = $item->fresh()->image_path;
        $this->assertNotSame($firstPath, $secondPath);
        Storage::disk('public')->assertExists($secondPath);
        Storage::disk('public')->assertMissing($firstPath);

        $this->actingAs($user)->get("/master/items/{$item->id}")
            ->assertOk()
            ->assertInertia(fn ($page) => $page->component('Master/ItemDetail')->where('item.image_path', $secondPath));
        $this->actingAs($user)->get('/master/items')
            ->assertOk()
            ->assertInertia(fn ($page) => $page->component('Master/Items')->where('items.data', fn ($rows) => collect($rows)->contains('code', 'ITMIMG')));
    }
}
