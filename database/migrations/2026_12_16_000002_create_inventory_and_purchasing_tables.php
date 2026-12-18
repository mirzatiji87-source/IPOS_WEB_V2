<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // ---------- Inventory ----------
        Schema::create('cost_layers', function (Blueprint $t) {
            $t->id();
            $t->foreignId('item_id')->constrained()->cascadeOnDelete();
            $t->foreignId('warehouse_id')->nullable()->constrained()->nullOnDelete();
            $t->string('source_type', 100);
            $t->unsignedBigInteger('source_id')->nullable();
            $t->dateTime('layer_date');
            $t->decimal('qty_original', 18, 4);
            $t->decimal('qty_remaining', 18, 4);
            $t->decimal('unit_cost', 18, 4);
            $t->decimal('total_cost_original', 18, 2);
            $t->boolean('is_active')->default(true);
            $t->timestamps();
            $t->index(['item_id', 'warehouse_id', 'layer_date', 'id']);
        });

        Schema::create('stock_movements', function (Blueprint $t) {
            $t->id();
            $t->foreignId('item_id')->constrained()->cascadeOnDelete();
            $t->foreignId('warehouse_id')->nullable()->constrained()->nullOnDelete();
            $t->foreignId('unit_id')->nullable()->constrained()->nullOnDelete();
            $t->decimal('qty_base', 18, 4); // signed, base unit
            $t->decimal('qty_unit', 18, 4); // snapshot qty in transacted unit
            $t->decimal('conversion_factor', 18, 6)->default(1);
            $t->decimal('unit_cost', 18, 4)->default(0);
            $t->decimal('total_cost', 18, 2)->default(0);
            $t->string('source_type', 100);
            $t->unsignedBigInteger('source_id')->nullable();
            $t->foreignId('cost_layer_id')->nullable()->constrained()->nullOnDelete();
            $t->foreignId('serial_number_id')->nullable()->constrained()->nullOnDelete();
            $t->foreignId('reverses_movement_id')->nullable()->constrained('stock_movements')->nullOnDelete();
            $t->dateTime('movement_date');
            $t->text('note')->nullable();
            $t->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $t->string('idempotency_key', 120)->nullable()->unique();
            $t->timestamps();
            $t->index(['item_id', 'warehouse_id', 'movement_date']);
            $t->index(['source_type', 'source_id']);
        });

        Schema::create('cost_layer_allocations', function (Blueprint $t) {
            $t->id();
            $t->foreignId('stock_movement_id')->constrained()->cascadeOnDelete();
            $t->foreignId('cost_layer_id')->constrained()->cascadeOnDelete();
            $t->decimal('qty', 18, 4);
            $t->decimal('unit_cost', 18, 4);
            $t->decimal('total_cost', 18, 2);
            $t->timestamps();
            $t->index(['stock_movement_id']);
        });

        Schema::create('serial_movements', function (Blueprint $t) {
            $t->id();
            $t->foreignId('serial_number_id')->constrained()->cascadeOnDelete();
            $t->string('from_status', 30)->nullable();
            $t->string('to_status', 30);
            $t->foreignId('from_warehouse_id')->nullable()->constrained('warehouses')->nullOnDelete();
            $t->foreignId('to_warehouse_id')->nullable()->constrained('warehouses')->nullOnDelete();
            $t->string('source_type', 100);
            $t->unsignedBigInteger('source_id')->nullable();
            $t->dateTime('movement_date');
            $t->timestamps();
        });

        Schema::create('stock_ins', function (Blueprint $t) {
            $t->id();
            $t->string('document_number', 50)->unique();
            $t->date('transaction_date');
            $t->foreignId('warehouse_id')->nullable()->constrained()->nullOnDelete();
            $t->enum('status', ['draft', 'posted', 'void'])->default('draft');
            $t->dateTime('posted_at')->nullable();
            $t->foreignId('posted_by')->nullable()->constrained('users')->nullOnDelete();
            $t->text('note')->nullable();
            $t->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $t->timestamps();
        });
        Schema::create('stock_in_items', function (Blueprint $t) {
            $t->id();
            $t->foreignId('stock_in_id')->constrained()->cascadeOnDelete();
            $t->foreignId('item_id')->constrained();
            $t->foreignId('unit_id')->nullable()->constrained()->nullOnDelete();
            $t->decimal('qty_unit', 18, 4);
            $t->decimal('qty_base', 18, 4);
            $t->decimal('conversion_factor', 18, 6)->default(1);
            $t->decimal('unit_cost', 18, 4)->default(0);
            $t->string('serial_numbers', 1000)->nullable();
            $t->timestamps();
        });

        Schema::create('stock_outs', function (Blueprint $t) {
            $t->id();
            $t->string('document_number', 50)->unique();
            $t->date('transaction_date');
            $t->foreignId('warehouse_id')->nullable()->constrained()->nullOnDelete();
            $t->enum('status', ['draft', 'posted', 'void'])->default('draft');
            $t->dateTime('posted_at')->nullable();
            $t->foreignId('posted_by')->nullable()->constrained('users')->nullOnDelete();
            $t->text('reason')->nullable();
            $t->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $t->timestamps();
        });
        Schema::create('stock_out_items', function (Blueprint $t) {
            $t->id();
            $t->foreignId('stock_out_id')->constrained()->cascadeOnDelete();
            $t->foreignId('item_id')->constrained();
            $t->foreignId('unit_id')->nullable()->constrained()->nullOnDelete();
            $t->decimal('qty_unit', 18, 4);
            $t->decimal('qty_base', 18, 4);
            $t->decimal('conversion_factor', 18, 6)->default(1);
            $t->string('serial_numbers', 1000)->nullable();
            $t->timestamps();
        });

        Schema::create('warehouse_transfers', function (Blueprint $t) {
            $t->id();
            $t->string('document_number', 50)->unique();
            $t->date('transaction_date');
            $t->foreignId('from_warehouse_id')->nullable()->constrained('warehouses')->nullOnDelete();
            $t->foreignId('to_warehouse_id')->nullable()->constrained('warehouses')->nullOnDelete();
            $t->enum('status', ['draft', 'posted', 'void'])->default('draft');
            $t->dateTime('posted_at')->nullable();
            $t->foreignId('posted_by')->nullable()->constrained('users')->nullOnDelete();
            $t->text('note')->nullable();
            $t->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $t->timestamps();
        });
        Schema::create('warehouse_transfer_items', function (Blueprint $t) {
            $t->id();
            $t->foreignId('warehouse_transfer_id')->constrained()->cascadeOnDelete();
            $t->foreignId('item_id')->constrained();
            $t->foreignId('unit_id')->nullable()->constrained()->nullOnDelete();
            $t->decimal('qty_unit', 18, 4);
            $t->decimal('qty_base', 18, 4);
            $t->decimal('conversion_factor', 18, 6)->default(1);
            $t->string('serial_numbers', 1000)->nullable();
            $t->timestamps();
        });

        Schema::create('stock_opnames', function (Blueprint $t) {
            $t->id();
            $t->string('document_number', 50)->unique();
            $t->date('transaction_date');
            $t->foreignId('warehouse_id')->nullable()->constrained()->nullOnDelete();
            $t->enum('status', ['draft', 'posted', 'void'])->default('draft');
            $t->dateTime('posted_at')->nullable();
            $t->foreignId('posted_by')->nullable()->constrained('users')->nullOnDelete();
            $t->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $t->text('note')->nullable();
            $t->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $t->timestamps();
        });
        Schema::create('stock_opname_items', function (Blueprint $t) {
            $t->id();
            $t->foreignId('stock_opname_id')->constrained()->cascadeOnDelete();
            $t->foreignId('item_id')->constrained();
            $t->decimal('system_qty', 18, 4)->default(0);
            $t->decimal('physical_qty', 18, 4)->default(0);
            $t->decimal('difference_qty', 18, 4)->default(0);
            $t->text('reason')->nullable();
            $t->timestamps();
        });

        // ---------- Purchasing ----------
        Schema::create('purchase_orders', function (Blueprint $t) {
            $t->id();
            $t->string('document_number', 50)->unique();
            $t->date('transaction_date');
            $t->date('expected_date')->nullable();
            $t->foreignId('supplier_id')->constrained();
            $t->string('supplier_code', 50)->nullable();
            $t->string('supplier_name')->nullable();
            $t->foreignId('warehouse_id')->nullable()->constrained()->nullOnDelete();
            $t->enum('status', ['draft', 'open', 'partially_received', 'fulfilled', 'cancelled', 'void'])->default('draft');
            $t->decimal('subtotal', 18, 2)->default(0);
            $t->decimal('discount_amount', 18, 2)->default(0);
            $t->decimal('tax_amount', 18, 2)->default(0);
            $t->decimal('grand_total', 18, 2)->default(0);
            $t->decimal('dp_amount', 18, 2)->default(0);
            $t->decimal('received_amount', 18, 2)->default(0);
            $t->dateTime('posted_at')->nullable();
            $t->text('note')->nullable();
            $t->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $t->timestamps();
        });
        Schema::create('purchase_order_items', function (Blueprint $t) {
            $t->id();
            $t->foreignId('purchase_order_id')->constrained()->cascadeOnDelete();
            $t->foreignId('item_id')->constrained();
            $t->string('item_code', 50)->nullable();
            $t->string('item_name')->nullable();
            $t->foreignId('unit_id')->nullable()->constrained()->nullOnDelete();
            $t->string('unit_code', 50)->nullable();
            $t->decimal('qty_unit', 18, 4);
            $t->decimal('qty_base', 18, 4);
            $t->decimal('conversion_factor', 18, 6)->default(1);
            $t->decimal('unit_price', 18, 2)->default(0);
            $t->decimal('discount_percent', 8, 4)->default(0);
            $t->decimal('line_total', 18, 2)->default(0);
            $t->decimal('received_qty_base', 18, 4)->default(0);
            $t->timestamps();
        });

        Schema::create('purchases', function (Blueprint $t) {
            $t->id();
            $t->string('document_number', 50)->unique();
            $t->date('transaction_date');
            $t->date('due_date')->nullable();
            $t->foreignId('supplier_id')->constrained();
            $t->string('supplier_code', 50)->nullable();
            $t->string('supplier_name')->nullable();
            $t->foreignId('purchase_order_id')->nullable()->constrained()->nullOnDelete();
            $t->foreignId('warehouse_id')->nullable()->constrained()->nullOnDelete();
            $t->string('invoice_number', 100)->nullable();
            $t->enum('status', ['draft', 'posted', 'void'])->default('draft');
            $t->dateTime('posted_at')->nullable();
            $t->decimal('subtotal', 18, 2)->default(0);
            $t->decimal('discount_amount', 18, 2)->default(0);
            $t->string('tax_code', 50)->nullable();
            $t->decimal('tax_rate', 8, 4)->default(0);
            $t->decimal('tax_amount', 18, 2)->default(0);
            $t->decimal('grand_total', 18, 2)->default(0);
            $t->decimal('paid_amount', 18, 2)->default(0);
            $t->enum('payment_status', ['unpaid', 'partial', 'paid'])->default('unpaid');
            $t->text('note')->nullable();
            $t->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $t->timestamps();
            $t->index(['supplier_id', 'status']);
        });
        Schema::create('purchase_items', function (Blueprint $t) {
            $t->id();
            $t->foreignId('purchase_id')->constrained()->cascadeOnDelete();
            $t->foreignId('purchase_order_item_id')->nullable()->constrained()->nullOnDelete();
            $t->foreignId('item_id')->constrained();
            $t->string('item_code', 50)->nullable();
            $t->string('item_name')->nullable();
            $t->foreignId('unit_id')->nullable()->constrained()->nullOnDelete();
            $t->string('unit_code', 50)->nullable();
            $t->foreignId('warehouse_id')->nullable()->constrained()->nullOnDelete();
            $t->decimal('qty_unit', 18, 4);
            $t->decimal('qty_base', 18, 4);
            $t->decimal('conversion_factor', 18, 6)->default(1);
            $t->decimal('unit_price', 18, 2)->default(0);
            $t->decimal('discount_percent', 8, 4)->default(0);
            $t->decimal('tax_amount', 18, 2)->default(0);
            $t->decimal('line_total', 18, 2)->default(0);
            $t->decimal('unit_cost', 18, 4)->default(0);
            $t->decimal('returned_qty_base', 18, 4)->default(0);
            $t->string('serial_numbers', 1000)->nullable();
            $t->timestamps();
        });

        Schema::create('supplier_payments', function (Blueprint $t) {
            $t->id();
            $t->string('document_number', 50)->unique();
            $t->date('transaction_date');
            $t->foreignId('supplier_id')->constrained();
            $t->foreignId('purchase_order_id')->nullable()->constrained()->nullOnDelete();
            $t->enum('method', ['cash', 'bank_transfer', 'card', 'e_money', 'other'])->default('cash');
            $t->foreignId('bank_id')->nullable()->constrained()->nullOnDelete();
            $t->string('reference', 100)->nullable();
            $t->decimal('amount', 18, 2);
            $t->enum('status', ['posted', 'void'])->default('posted');
            $t->string('idempotency_key', 120)->nullable()->unique();
            $t->text('note')->nullable();
            $t->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $t->timestamps();
            $t->index(['supplier_id', 'transaction_date']);
        });
        Schema::create('supplier_payment_allocations', function (Blueprint $t) {
            $t->id();
            $t->foreignId('supplier_payment_id')->constrained()->cascadeOnDelete();
            $t->foreignId('purchase_id')->constrained()->cascadeOnDelete();
            $t->decimal('amount', 18, 2);
            $t->timestamps();
            $t->unique(['supplier_payment_id', 'purchase_id'], 'sp_alloc_uq');
        });

        Schema::create('purchase_returns', function (Blueprint $t) {
            $t->id();
            $t->string('document_number', 50)->unique();
            $t->date('transaction_date');
            $t->foreignId('supplier_id')->constrained();
            $t->foreignId('purchase_id')->nullable()->constrained()->nullOnDelete();
            $t->enum('status', ['draft', 'posted', 'void'])->default('draft');
            $t->dateTime('posted_at')->nullable();
            $t->decimal('grand_total', 18, 2)->default(0);
            $t->text('reason')->nullable();
            $t->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $t->timestamps();
        });
        Schema::create('purchase_return_items', function (Blueprint $t) {
            $t->id();
            $t->foreignId('purchase_return_id')->constrained()->cascadeOnDelete();
            $t->foreignId('purchase_item_id')->nullable()->constrained()->nullOnDelete();
            $t->foreignId('item_id')->constrained();
            $t->foreignId('unit_id')->nullable()->constrained()->nullOnDelete();
            $t->decimal('qty_unit', 18, 4);
            $t->decimal('qty_base', 18, 4);
            $t->decimal('conversion_factor', 18, 6)->default(1);
            $t->decimal('unit_cost', 18, 4)->default(0);
            $t->decimal('line_total', 18, 2)->default(0);
            $t->string('serial_numbers', 1000)->nullable();
            $t->timestamps();
        });
    }

    public function down(): void
    {
        foreach (['purchase_return_items','purchase_returns','supplier_payment_allocations','supplier_payments','purchase_items','purchases','purchase_order_items','purchase_orders','stock_opname_items','stock_opnames','warehouse_transfer_items','warehouse_transfers','stock_out_items','stock_outs','stock_in_items','stock_ins','serial_movements','cost_layer_allocations','stock_movements','cost_layers'] as $tbl) {
            Schema::dropIfExists($tbl);
        }
    }
};
