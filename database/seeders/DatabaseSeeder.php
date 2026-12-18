<?php
namespace Database\Seeders;

use App\Models\Account;
use App\Models\AccountMapping;
use App\Models\Brand;
use App\Models\Category;
use App\Models\Customer;
use App\Models\CustomerGroup;
use App\Models\Item;
use App\Models\Salesperson;
use App\Models\Supplier;
use App\Models\Tax;
use App\Models\Unit;
use App\Models\User;
use App\Models\Warehouse;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // Permissions
        $perms = [
            'master.view', 'master.create', 'master.update', 'master.delete',
            'purchases.view', 'purchases.create', 'purchases.update', 'purchases.delete', 'purchases.post',
            'sales.view', 'sales.create', 'sales.update', 'sales.delete', 'sales.post', 'sales.pos',
            'inventory.view', 'inventory.create', 'inventory.update', 'inventory.post',
            'accounting.view', 'accounting.create', 'accounting.update', 'accounting.post',
            'reports.view', 'reports.export',
            'settings.manage', 'settings.users', 'settings.backup',
        ];
        foreach ($perms as $p) Permission::findOrCreate($p);

        $super = Role::findOrCreate('superadmin');
        $super->syncPermissions(Permission::all());

        $admin = Role::findOrCreate('admin');
        $admin->syncPermissions(collect($perms)->reject(fn ($p) => $p === 'settings.backup')->all());

        $staffPerms = ['master.view','purchases.view','purchases.create','sales.view','sales.create','inventory.view','inventory.create','reports.view'];
        Role::findOrCreate('staff')->syncPermissions($staffPerms);

        $kasirPerms = ['master.view','sales.view','sales.pos','sales.create','inventory.view'];
        Role::findOrCreate('kasir')->syncPermissions($kasirPerms);

        // Users
        $adminUser = User::updateOrCreate(['email' => 'admin@ipos.local'], [
            'name' => 'Administrator', 'password' => Hash::make('password123'), 'is_active' => true,
        ]);
        $adminUser->assignRole('superadmin');

        $kasirUser = User::updateOrCreate(['email' => 'kasir@ipos.local'], [
            'name' => 'Kasir Demo', 'password' => Hash::make('password123'), 'is_active' => true,
        ]);
        $kasirUser->assignRole('kasir');

        // Masters
        $pcs = Unit::updateOrCreate(['code' => 'PCS'], ['name' => 'Pieces', 'is_active' => true]);
        $pak = Unit::updateOrCreate(['code' => 'PAK'], ['name' => 'Pak', 'is_active' => true]);
        $dus = Unit::updateOrCreate(['code' => 'DUS'], ['name' => 'Dus', 'is_active' => true]);
        $brand = Brand::updateOrCreate(['code' => 'BRD01'], ['name' => 'Merek Contoh', 'is_active' => true]);
        $cat = Category::updateOrCreate(['code' => 'CAT01'], ['name' => 'Umum', 'is_active' => true]);
        Warehouse::updateOrCreate(['code' => 'WH01'], ['name' => 'Gudang Utama', 'is_active' => true, 'is_default' => true]);
        Warehouse::updateOrCreate(['code' => 'WH02'], ['name' => 'Gudang Cabang', 'is_active' => true]);
        Tax::firstOrCreate(['code' => 'PPN11', 'effective_from' => '2025-01-01'], ['name' => 'PPN 11% (konfigurasi)', 'rate_percent' => 11, 'is_active' => true]);

        $supplier = Supplier::updateOrCreate(['code' => 'SUP001'], ['name' => 'Supplier Contoh', 'is_active' => true, 'payment_term_days' => 30]);
        $group = CustomerGroup::updateOrCreate(['code' => 'GRP01'], ['name' => 'Umum', 'discount_percent' => 0, 'is_active' => true]);
        $sp = Salesperson::updateOrCreate(['code' => 'SLS001'], ['name' => 'Sales Contoh', 'is_active' => true, 'commission_config' => null]);
        Customer::updateOrCreate(['code' => 'CUS001'], ['name' => 'Pelanggan Contoh', 'customer_group_id' => $group->id, 'default_salesperson_id' => $sp->id, 'is_active' => true]);

        $item = Item::updateOrCreate(['code' => 'ITM001'], [
            'name' => 'Barang Contoh', 'type' => 'INV', 'brand_id' => $brand->id, 'category_id' => $cat->id,
            'base_unit_id' => $pcs->id, 'purchase_unit_id' => $dus->id, 'sale_unit_id' => $pcs->id,
            'min_stock' => 5, 'cost_price' => 7000, 'sale_price' => 10000, 'barcode' => '899000000001',
            'earn_points' => true, 'is_active' => true,
        ]);
        $item->conversions()->updateOrCreate(['from_unit_id' => $dus->id, 'to_unit_id' => $pcs->id], ['factor' => 12]);
        $item->conversions()->updateOrCreate(['from_unit_id' => $pak->id, 'to_unit_id' => $pcs->id], ['factor' => 6]);

        Item::updateOrCreate(['code' => 'SRV001'], [
            'name' => 'Jasa Servis', 'type' => 'SRV', 'base_unit_id' => $pcs->id,
            'sale_price' => 50000, 'cost_price' => 0, 'earn_points' => true, 'is_active' => true,
        ]);

        // COA template (generic, editable)
        $accounts = [
            ['1111', 'Kas', 'asset', 'debit', false, null],
            ['1112', 'Bank', 'asset', 'debit', false, null],
            ['1121', 'Piutang Usaha', 'asset', 'debit', true, 'ar'],
            ['1131', 'Persediaan', 'asset', 'debit', true, 'inventory'],
            ['1141', 'Pajak Masukan', 'asset', 'debit', false, null],
            ['1151', 'Uang Muka Pembelian', 'asset', 'debit', false, null],
            ['2111', 'Hutang Usaha', 'liability', 'credit', true, 'ap'],
            ['2121', 'Pajak Keluaran', 'liability', 'credit', false, null],
            ['2131', 'Uang Muka Pelanggan', 'liability', 'credit', false, null],
            ['2132', 'Kredit Pelanggan', 'liability', 'credit', false, null],
            ['3111', 'Modal', 'equity', 'credit', false, null],
            ['4111', 'Pendapatan Penjualan', 'revenue', 'credit', false, null],
            ['5111', 'Harga Pokok Penjualan', 'cogs', 'debit', false, null],
            ['6111', 'Beban Operasional', 'expense', 'debit', false, null],
            ['6112', 'Beban Penyesuaian Stok', 'expense', 'debit', false, null],
            ['6113', 'Beban Program Point', 'expense', 'debit', false, null],
        ];
        $byCode = [];
        foreach ($accounts as [$code, $name, $type, $nb, $control, $sub]) {
            $byCode[$code] = Account::updateOrCreate(['code' => $code], [
                'name' => $name, 'type' => $type, 'normal_balance' => $nb, 'is_active' => true, 'is_control' => $control, 'subledger_type' => $sub,
            ]);
        }
        $map = [
            'purchase_inventory' => $byCode['1131']->id,
            'purchase_accounts_payable' => $byCode['2111']->id,
            'purchase_vat_input' => $byCode['1141']->id,
            'purchase_cash' => $byCode['1111']->id,
            'purchase_supplier_advance' => $byCode['1151']->id,
            'purchase_return_payable' => $byCode['2111']->id,
            'supplier_payment_payable' => $byCode['2111']->id,
            'supplier_payment_cash' => $byCode['1111']->id,
            'supplier_payment_bank' => $byCode['1112']->id,
            'sales_revenue' => $byCode['4111']->id,
            'sales_accounts_receivable' => $byCode['1121']->id,
            'sales_cash' => $byCode['1111']->id,
            'sales_vat_output' => $byCode['2121']->id,
            'sales_cogs' => $byCode['5111']->id,
            'sales_inventory' => $byCode['1131']->id,
            'sales_customer_advance' => $byCode['2131']->id,
            'sales_customer_credit' => $byCode['2132']->id,
            'sales_points_redeem' => $byCode['6113']->id,
            'sales_receipt_receivable' => $byCode['1121']->id,
            'sales_receipt_cash' => $byCode['1111']->id,
            'sales_receipt_bank' => $byCode['1112']->id,
            'sales_refund_cash' => $byCode['1111']->id,
            'sales_refund_bank' => $byCode['1112']->id,
            'sales_return_revenue' => $byCode['4111']->id,
            'sales_return_receivable' => $byCode['1121']->id,
            'sales_return_cogs' => $byCode['5111']->id,
            'stock_adjustment_inventory' => $byCode['1131']->id,
            'stock_adjustment_expense' => $byCode['6112']->id,
        ];
        foreach ($map as $k => $accId) {
            AccountMapping::updateOrCreate(['key' => $k], ['label' => ucwords(str_replace('_', ' ', $k)), 'account_id' => $accId]);
        }

        $this->command?->info('Seed selesai: admin@ipos.local / kasir@ipos.local (password123)');
    }
}
