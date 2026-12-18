<?php
namespace Tests\Feature\Sales;

use App\Models\Item;
use App\Models\SalesInvoice;
use App\Models\User;
use App\Services\StockService;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class SalesPosPermissionTest extends TestCase
{
    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
        $this->admin = User::where('email', 'admin@ipos.local')->firstOrFail();
        $item = Item::where('code', 'ITM001')->firstOrFail();
        app(StockService::class)->stockIn($item, null, '20', '7000', 'Seed', 1, '2026-01-01 00:00:00');
    }

    private function makeUser(string $email, string $roleName, array $permissions): User
    {
        $role = Role::findOrCreate($roleName);
        $role->syncPermissions($permissions);
        $user = User::create([
            'name' => $roleName . ' User',
            'email' => $email,
            'password' => Hash::make('password123'),
            'is_active' => true,
        ]);
        $user->assignRole($role);
        return $user;
    }

    private function posPayload(Item $item): array
    {
        return [
            'transaction_date' => '2026-01-02',
            'channel' => 'pos',
            'idempotency_key' => 'pos-only-test-1',
            'payments' => [['method' => 'cash', 'amount' => 10000]],
            'items' => [['item_id' => $item->id, 'qty_unit' => 1, 'unit_price' => 10000]],
        ];
    }

    public function test_sales_pos_only_can_complete_pos_but_cannot_post_backoffice(): void
    {
        $item = Item::where('code', 'ITM001')->firstOrFail();
        $posOnly = $this->makeUser('pos-only@test.local', 'pos_only', ['sales.pos']);

        $this->actingAs($posOnly)->get('/sales/pos')->assertOk();
        $this->actingAs($posOnly)->get('/sales/invoices')->assertForbidden();
        $this->actingAs($posOnly)->postJson('/sales/pos/quote', [
            'transaction_date' => '2026-01-02',
            'items' => [['item_id' => $item->id, 'qty_unit' => 1, 'unit_price' => 10000]],
        ])->assertOk();

        $this->actingAs($posOnly)->post('/sales/invoices', $this->posPayload($item))
            ->assertRedirect('/sales/pos')->assertSessionHasNoErrors();

        $invoice = SalesInvoice::firstOrFail();
        $this->assertSame('pos', $invoice->channel);
        $this->assertSame((int) $posOnly->id, (int) $invoice->created_by);
        $this->assertSame('19.0000', app(StockService::class)->balance($item->id));

        $this->actingAs($posOnly)->post('/sales/invoices', [
            'transaction_date' => '2026-01-02',
            'channel' => 'backoffice',
            'customer_id' => \App\Models\Customer::firstOrFail()->id,
            'items' => [['item_id' => $item->id, 'qty_unit' => 1, 'unit_price' => 10000]],
        ])->assertForbidden();

        $this->assertSame(1, SalesInvoice::count());
        $this->assertSame('19.0000', app(StockService::class)->balance($item->id));
    }

    public function test_sales_create_only_cannot_open_or_post_pos(): void
    {
        $item = Item::where('code', 'ITM001')->firstOrFail();
        $backofficeOnly = $this->makeUser('backoffice-only@test.local', 'backoffice_only', ['sales.create']);

        $this->actingAs($backofficeOnly)->get('/sales/pos')->assertForbidden();
        $this->actingAs($backofficeOnly)->postJson('/sales/pos/quote', [
            'transaction_date' => '2026-01-02',
            'items' => [['item_id' => $item->id, 'qty_unit' => 1, 'unit_price' => 10000]],
        ])->assertForbidden();
        $this->actingAs($backofficeOnly)->post('/sales/invoices', $this->posPayload($item))
            ->assertForbidden();

        $this->assertDatabaseCount('sales_invoices', 0);
        $this->assertSame('20.0000', app(StockService::class)->balance($item->id));

        $this->actingAs($backofficeOnly)->post('/sales/invoices', [
            'transaction_date' => '2026-01-02',
            'channel' => 'backoffice',
            'customer_id' => \App\Models\Customer::firstOrFail()->id,
            'items' => [['item_id' => $item->id, 'qty_unit' => 1, 'unit_price' => 10000]],
        ])->assertRedirect()->assertSessionHasNoErrors();

        $this->assertSame(1, SalesInvoice::where('channel', 'backoffice')->count());
        $this->assertSame('19.0000', app(StockService::class)->balance($item->id));
    }
}
