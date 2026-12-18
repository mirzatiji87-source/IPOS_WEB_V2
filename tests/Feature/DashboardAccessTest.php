<?php
namespace Tests\Feature;

use App\Models\Customer;
use App\Models\SalesInvoice;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Support\Facades\Hash;
use Inertia\Testing\AssertableInertia as Assert;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class DashboardAccessTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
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

    private function seedFinancialData(): void
    {
        $customer = Customer::firstOrFail();
        SalesInvoice::create([
            'document_number' => 'INV-DASH-1',
            'transaction_date' => '2026-01-02',
            'customer_id' => $customer->id,
            'customer_name' => $customer->name,
            'channel' => 'backoffice',
            'status' => 'posted',
            'posted_at' => '2026-01-02 10:00:00',
            'grand_total' => '15000.00',
            'outstanding' => '15000.00',
            'payment_status' => 'unpaid',
            'cogs_amount' => '7000.00',
        ]);
    }

    public function test_kasir_is_redirected_to_pos_from_dashboard_direct_urls(): void
    {
        $kasir = User::where('email', 'kasir@ipos.local')->firstOrFail();
        $this->actingAs($kasir)->get('/dashboard')->assertRedirect('/sales/pos');
        $this->actingAs($kasir)->get('/')->assertRedirect('/sales/pos');
    }

    public function test_limited_dashboard_hides_financial_data_without_report_or_accounting_permission(): void
    {
        $this->seedFinancialData();
        $user = $this->makeUser('inventory-only@test.local', 'inventory_only', ['inventory.view']);

        $this->actingAs($user)->get('/dashboard?from=2026-01-01&to=2026-01-31')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Dashboard')
                ->where('can.finance', false)
                ->where('can.low_stock', true)
                ->where('recentSales', [])
                ->where('recentPurchases', [])
                ->has('stats', fn ($stats) => $stats
                    ->where('from', '2026-01-01')
                    ->where('to', '2026-01-31')
                    ->where('low_stock_count', 1)
                    ->missing('sales')
                    ->missing('cogs')
                    ->missing('purchases')
                    ->missing('ar_outstanding')
                    ->missing('ap_outstanding')
                )
            );
    }

    public function test_dashboard_forbidden_without_any_allowed_permission(): void
    {
        $user = $this->makeUser('master-only@test.local', 'master_only', ['master.view']);
        $this->actingAs($user)->get('/dashboard')->assertForbidden();
        $this->actingAs($user)->get('/')->assertForbidden();
    }

    public function test_sales_view_without_finance_permission_cannot_open_dashboard(): void
    {
        $this->seedFinancialData();
        $user = $this->makeUser('sales-only@test.local', 'sales_only', ['sales.view']);
        $this->actingAs($user)->get('/dashboard')->assertForbidden();
    }

    public function test_accounting_permission_gets_permission_based_financial_dashboard(): void
    {
        $this->seedFinancialData();
        $user = $this->makeUser('accounting-only@test.local', 'accounting_only', ['accounting.view']);

        $this->actingAs($user)->get('/dashboard?from=2026-01-01&to=2026-01-31')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Dashboard')
                ->where('can.finance', true)
                ->where('stats.sales', '15000.00')
                ->where('stats.cogs', '7000.00')
                ->where('stats.ar_outstanding', '15000.00')
                ->where('recentSales.0.document_number', 'INV-DASH-1')
            );
    }
}
