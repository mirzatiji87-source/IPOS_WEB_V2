<?php

use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\Master\BankController;
use App\Http\Controllers\Master\BrandController;
use App\Http\Controllers\Master\CategoryController;
use App\Http\Controllers\Master\CustomerController;
use App\Http\Controllers\Master\ItemController;
use App\Http\Controllers\Master\PointSettingController;
use App\Http\Controllers\Master\SalespersonController;
use App\Http\Controllers\Master\SupplierController;
use App\Http\Controllers\Master\UnitController;
use App\Http\Controllers\Master\WarehouseController;
use App\Http\Controllers\Inventory\StockController;
use App\Http\Controllers\Purchases\PurchaseController;
use App\Http\Controllers\Purchases\PurchaseOrderController;
use App\Http\Controllers\Purchases\PurchaseReturnController;
use App\Http\Controllers\Purchases\SupplierPaymentController;
use App\Http\Controllers\Sales\SalesInvoiceController;
use App\Http\Controllers\Sales\SalesOrderController;
use App\Http\Controllers\Sales\SalesOrderPaymentController;
use App\Http\Controllers\Sales\SalesPaymentController;
use App\Http\Controllers\Sales\SalesReturnController;
use App\Http\Controllers\Accounting\AccountController;
use App\Http\Controllers\ProcessData\PeriodController;
use App\Http\Controllers\Reports\ReportController;
use App\Http\Controllers\Settings\SettingsController;
use App\Http\Controllers\Settings\ImportController;
use App\Http\Controllers\Settings\BackupController;
use Illuminate\Support\Facades\Route;

Route::get('/login', [AuthenticatedSessionController::class, 'create'])->name('login')->middleware('guest');
Route::post('/login', [AuthenticatedSessionController::class, 'store'])->middleware('guest');
Route::post('/logout', [AuthenticatedSessionController::class, 'destroy'])->name('logout')->middleware('auth');

Route::middleware('auth')->group(function () {
    Route::get('/', [\App\Http\Controllers\DashboardController::class, 'index'])->name('dashboard.index');
    Route::get('/dashboard', [\App\Http\Controllers\DashboardController::class, 'index'])->name('dashboard');

    // Master Data (menu 1)
    Route::prefix('master')->name('master.')->group(function () {
        Route::resource('brands', BrandController::class)->except(['show','create','edit']);
        Route::resource('categories', CategoryController::class)->except(['show','create','edit']);
        Route::resource('units', UnitController::class)->except(['show','create','edit']);
        Route::resource('warehouses', WarehouseController::class)->except(['show','create','edit']);
        Route::resource('banks', BankController::class)->except(['show','create','edit']);
        Route::resource('suppliers', SupplierController::class)->except(['show','create','edit']);
        Route::resource('customers', CustomerController::class)->except(['show','create','edit']);
        Route::get('customer-groups', [CustomerController::class, 'groups'])->name('customer-groups.index');
        Route::post('customer-groups', [CustomerController::class, 'storeGroup'])->name('customer-groups.store');
        Route::put('customer-groups/{customerGroup}', [CustomerController::class, 'updateGroup'])->name('customer-groups.update');
        Route::delete('customer-groups/{customerGroup}', [CustomerController::class, 'destroyGroup'])->name('customer-groups.destroy');
        Route::resource('salespeople', SalespersonController::class)->except(['show','create','edit']);
        Route::resource('items', ItemController::class)->except(['create','edit']);
        Route::get('items/{item}/barcode', [ItemController::class, 'barcode'])->name('items.barcode');
        Route::get('points', [PointSettingController::class, 'index'])->name('points.index');
        Route::put('points', [PointSettingController::class, 'update'])->name('points.update');
    });

    // Purchases (menu 2)
    Route::prefix('purchases')->name('purchases.')->group(function () {
        Route::resource('orders', PurchaseOrderController::class)->except(['create','edit','update'])->parameters(['orders' => 'purchaseOrder']);
        Route::post('orders/{purchaseOrder}/cancel', [PurchaseOrderController::class, 'cancel'])->name('orders.cancel');
        Route::resource('invoices', PurchaseController::class)->except(['create','edit','update','destroy'])->parameters(['invoices' => 'purchase']);
        Route::get('price-history', [PurchaseController::class, 'priceHistory'])->name('price-history');
        Route::get('supplier-payments', [SupplierPaymentController::class, 'index'])->name('supplier-payments.index');
        Route::post('supplier-payments', [SupplierPaymentController::class, 'store'])->name('supplier-payments.store');
        Route::get('returns', [PurchaseReturnController::class, 'index'])->name('returns.index');
        Route::post('returns', [PurchaseReturnController::class, 'store'])->name('returns.store');
    });

    // Sales (menu 3)
    Route::prefix('sales')->name('sales.')->group(function () {
        Route::resource('orders', SalesOrderController::class)->except(['create','edit','update'])->parameters(['orders' => 'salesOrder']);
        Route::post('orders/{salesOrder}/cancel', [SalesOrderController::class, 'cancel'])->name('orders.cancel');
        Route::get('orders/{salesOrder}/quotation', [SalesOrderController::class, 'printQuotation'])->name('orders.quotation');
        Route::get('order-payments', [SalesOrderPaymentController::class, 'index'])->name('order-payments.index');
        Route::post('order-payments', [SalesOrderPaymentController::class, 'store'])->name('order-payments.store');
        Route::get('pos', [SalesInvoiceController::class, 'pos'])->name('pos');
        Route::post('pos/quote', [SalesInvoiceController::class, 'posQuote'])->name('pos.quote');
        Route::resource('invoices', SalesInvoiceController::class)->except(['create','edit','update','destroy'])->parameters(['invoices' => 'salesInvoice']);
        Route::get('invoices/{salesInvoice}/receipt', [SalesInvoiceController::class, 'printReceipt'])->name('invoices.receipt');
        Route::get('price-history', [SalesInvoiceController::class, 'priceHistory'])->name('price-history');
        Route::get('payments', [SalesPaymentController::class, 'index'])->name('payments.index');
        Route::post('payments', [SalesPaymentController::class, 'store'])->name('payments.store');
        Route::get('returns', [SalesReturnController::class, 'index'])->name('returns.index');
        Route::post('returns', [SalesReturnController::class, 'store'])->name('returns.store');
    });

    // Inventory (menu 4)
    Route::prefix('inventory')->name('inventory.')->group(function () {
        Route::get('balances', [StockController::class, 'balance'])->name('balances');
        Route::get('stock-card', [StockController::class, 'stockCard'])->name('stock-card');
        Route::get('stock-ins', [StockController::class, 'stockIns'])->name('stock-ins.index');
        Route::post('stock-ins', [StockController::class, 'storeStockIn'])->name('stock-ins.store');
        Route::get('stock-outs', [StockController::class, 'stockOuts'])->name('stock-outs.index');
        Route::post('stock-outs', [StockController::class, 'storeStockOut'])->name('stock-outs.store');
        Route::get('transfers', [StockController::class, 'transfers'])->name('transfers.index');
        Route::post('transfers', [StockController::class, 'storeTransfer'])->name('transfers.store');
        Route::get('opnames', [StockController::class, 'opnames'])->name('opnames.index');
        Route::post('opnames', [StockController::class, 'storeOpname'])->name('opnames.store');
        Route::get('serials', [StockController::class, 'serials'])->name('serials');
        Route::get('movements', [StockController::class, 'movements'])->name('movements');
    });

    // Accounting (menu 5)
    Route::prefix('accounting')->name('accounting.')->group(function () {
        Route::get('accounts', [AccountController::class, 'index'])->name('accounts.index');
        Route::post('accounts', [AccountController::class, 'store'])->name('accounts.store');
        Route::put('accounts/{account}', [AccountController::class, 'update'])->name('accounts.update');
        Route::delete('accounts/{account}', [AccountController::class, 'destroy'])->name('accounts.destroy');
        Route::get('mappings', [AccountController::class, 'mappings'])->name('mappings.index');
        Route::post('mappings', [AccountController::class, 'updateMapping'])->name('mappings.update');
        Route::get('journals', [AccountController::class, 'journals'])->name('journals.index');
        Route::post('journals', [AccountController::class, 'storeJournal'])->name('journals.store');
        Route::post('journals/{journal}/reverse', [AccountController::class, 'reverseJournal'])->name('journals.reverse');
        Route::get('cash', [AccountController::class, 'cash'])->name('cash.index');
        Route::post('cash', [AccountController::class, 'storeCash'])->name('cash.store');
        Route::get('openings', [AccountController::class, 'openings'])->name('openings.index');
        Route::post('openings', [AccountController::class, 'storeOpening'])->name('openings.store');
    });

    // Process Data (menu 6)
    Route::prefix('process-data')->name('process-data.')->group(function () {
        Route::get('periods', [PeriodController::class, 'index'])->name('periods.index');
        Route::get('preview', [PeriodController::class, 'preview'])->name('preview');
        Route::post('monthly', [PeriodController::class, 'processMonthly'])->name('monthly');
        Route::post('yearly', [PeriodController::class, 'processYearly'])->name('yearly');
        Route::post('reprocess', [PeriodController::class, 'markReprocess'])->name('reprocess');
    });

    // Reports (menu 7)
    Route::prefix('reports')->name('reports.')->group(function () {
        Route::get('master', [ReportController::class, 'master'])->name('master');
        Route::get('purchasing', [ReportController::class, 'purchasing'])->name('purchasing');
        Route::get('sales', [ReportController::class, 'sales'])->name('sales');
        Route::get('receivables', [ReportController::class, 'receivables'])->name('receivables');
        Route::get('inventory', [ReportController::class, 'inventory'])->name('inventory');
        Route::get('accounting', [ReportController::class, 'accounting'])->name('accounting');
        Route::get('export/{type}', [ReportController::class, 'export'])->name('export');
    });

    // Settings (menu 8)
    Route::prefix('settings')->name('settings.')->group(function () {
        Route::get('/', [SettingsController::class, 'index'])->name('index');
        Route::post('company', [SettingsController::class, 'updateCompany'])->name('company.update');
        Route::post('taxes', [SettingsController::class, 'storeTax'])->name('taxes.store');
        Route::post('users', [SettingsController::class, 'storeUser'])->name('users.store');
        Route::post('users/{user}/role', [SettingsController::class, 'updateUserRole'])->name('users.role');
        Route::get('import', [ImportController::class, 'index'])->name('import');
        Route::get('import/template', [ImportController::class, 'template'])->name('import.template');
        Route::post('import/preview', [ImportController::class, 'preview'])->name('import.preview');
        Route::post('import/perform', [ImportController::class, 'perform'])->name('import.perform');
        Route::get('backup/download', [BackupController::class, 'download'])->name('backup.download');
        Route::post('backup/restore', [BackupController::class, 'restore'])->name('backup.restore');
    });
});
