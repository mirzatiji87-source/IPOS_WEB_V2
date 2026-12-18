<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // ---------- Sales ----------
        Schema::create('sales_orders', function (Blueprint $t) {
            $t->id();
            $t->string('document_number', 50)->unique();
            $t->date('transaction_date');
            $t->date('valid_until')->nullable();
            $t->foreignId('customer_id')->nullable()->constrained()->nullOnDelete();
            $t->string('customer_code', 50)->nullable();
            $t->string('customer_name')->nullable();
            $t->foreignId('warehouse_id')->nullable()->constrained()->nullOnDelete();
            $t->enum('status', ['draft', 'open', 'fulfilled', 'cancelled', 'void'])->default('draft');
            $t->decimal('subtotal', 18, 2)->default(0);
            $t->decimal('discount_amount', 18, 2)->default(0);
            $t->decimal('tax_amount', 18, 2)->default(0);
            $t->decimal('grand_total', 18, 2)->default(0);
            $t->decimal('dp_amount', 18, 2)->default(0);
            $t->decimal('invoiced_amount', 18, 2)->default(0);
            $t->dateTime('posted_at')->nullable();
            $t->text('note')->nullable();
            $t->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $t->timestamps();
        });
        Schema::create('sales_order_items', function (Blueprint $t) {
            $t->id();
            $t->foreignId('sales_order_id')->constrained()->cascadeOnDelete();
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
            $t->decimal('tax_rate', 8, 4)->default(0);
            $t->decimal('line_total', 18, 2)->default(0);
            $t->decimal('invoiced_qty_base', 18, 4)->default(0);
            $t->timestamps();
        });
        Schema::create('sales_order_salespeople', function (Blueprint $t) {
            $t->id();
            $t->foreignId('sales_order_id')->constrained()->cascadeOnDelete();
            $t->foreignId('salesperson_id')->constrained();
            $t->unsignedInteger('slot'); // 1..4
            $t->timestamps();
            $t->unique(['sales_order_id', 'slot']);
        });

        Schema::create('sales_order_payments', function (Blueprint $t) {
            $t->id();
            $t->string('document_number', 50)->unique();
            $t->date('transaction_date');
            $t->foreignId('sales_order_id')->nullable()->constrained()->nullOnDelete();
            $t->foreignId('customer_id')->nullable()->constrained()->nullOnDelete();
            $t->enum('method', ['cash', 'bank_transfer', 'card', 'e_money', 'other'])->default('cash');
            $t->foreignId('bank_id')->nullable()->constrained()->nullOnDelete();
            $t->string('reference', 100)->nullable();
            $t->decimal('amount', 18, 2);
            $t->enum('status', ['posted', 'void'])->default('posted');
            $t->string('idempotency_key', 120)->nullable()->unique();
            $t->text('note')->nullable();
            $t->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $t->timestamps();
        });
        Schema::create('sales_order_payment_applications', function (Blueprint $t) {
            $t->id();
            $t->foreignId('sales_order_payment_id')->constrained()->cascadeOnDelete();
            // FK added in later migration after sales_invoices exists (forward reference)
            $t->unsignedBigInteger('sales_invoice_id')->nullable()->index();
            $t->decimal('amount', 18, 2);
            $t->enum('allocation_method', ['fifo_posted', 'manual'])->default('fifo_posted');
            $t->timestamps();
            $t->index(['sales_order_payment_id']);
        });

        Schema::create('sales_invoices', function (Blueprint $t) {
            $t->id();
            $t->string('document_number', 50)->unique();
            $t->date('transaction_date');
            $t->date('due_date')->nullable();
            $t->foreignId('customer_id')->nullable()->constrained()->nullOnDelete();
            $t->string('customer_code', 50)->nullable();
            $t->string('customer_name')->nullable();
            $t->foreignId('sales_order_id')->nullable()->constrained()->nullOnDelete();
            $t->foreignId('warehouse_id')->nullable()->constrained()->nullOnDelete();
            $t->enum('channel', ['backoffice', 'pos'])->default('backoffice');
            $t->enum('status', ['draft', 'posted', 'void'])->default('draft');
            $t->dateTime('posted_at')->nullable();
            $t->decimal('subtotal', 18, 2)->default(0);
            $t->decimal('discount_amount', 18, 2)->default(0);
            $t->string('tax_code', 50)->nullable();
            $t->decimal('tax_rate', 8, 4)->default(0);
            $t->decimal('tax_amount', 18, 2)->default(0);
            $t->decimal('grand_total', 18, 2)->default(0);
            $t->decimal('paid_amount', 18, 2)->default(0);
            $t->decimal('dp_applied_amount', 18, 2)->default(0);
            $t->decimal('credit_applied_amount', 18, 2)->default(0);
            $t->decimal('outstanding', 18, 2)->default(0);
            $t->enum('payment_status', ['unpaid', 'dp_only', 'partial', 'paid'])->default('unpaid');
            $t->decimal('points_redeemed', 18, 2)->default(0);
            $t->decimal('points_earned', 18, 2)->default(0);
            $t->decimal('cogs_amount', 18, 2)->default(0);
            $t->text('note')->nullable();
            $t->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $t->string('idempotency_key', 120)->nullable()->unique();
            $t->timestamps();
            $t->index(['customer_id', 'status']);
        });
        Schema::create('sales_invoice_items', function (Blueprint $t) {
            $t->id();
            $t->foreignId('sales_invoice_id')->constrained()->cascadeOnDelete();
            $t->foreignId('sales_order_item_id')->nullable()->constrained()->nullOnDelete();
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
            $t->decimal('discount_amount', 18, 2)->default(0);
            $t->decimal('tax_rate', 8, 4)->default(0);
            $t->decimal('tax_amount', 18, 2)->default(0);
            $t->decimal('line_total', 18, 2)->default(0);
            $t->decimal('unit_cogs', 18, 4)->default(0);
            $t->decimal('cogs_amount', 18, 2)->default(0);
            $t->decimal('returned_qty_base', 18, 4)->default(0);
            $t->boolean('earn_points')->default(true);
            $t->string('serial_numbers', 1000)->nullable();
            $t->timestamps();
        });
        Schema::create('sales_invoice_salespeople', function (Blueprint $t) {
            $t->id();
            $t->foreignId('sales_invoice_id')->constrained()->cascadeOnDelete();
            $t->foreignId('salesperson_id')->constrained();
            $t->unsignedInteger('slot'); // 1..4
            $t->decimal('commission_amount', 18, 2)->nullable(); // BLOCKED formula until config valid
            $t->timestamps();
            $t->unique(['sales_invoice_id', 'slot']);
        });
        Schema::create('sales_invoice_payments', function (Blueprint $t) {
            $t->id();
            $t->foreignId('sales_invoice_id')->constrained()->cascadeOnDelete();
            $t->enum('method', ['cash', 'bank_transfer', 'card', 'e_money', 'other'])->default('cash');
            $t->foreignId('bank_id')->nullable()->constrained()->nullOnDelete();
            $t->string('reference', 100)->nullable();
            $t->decimal('amount', 18, 2);
            $t->timestamps();
        });

        Schema::create('sales_payments', function (Blueprint $t) {
            $t->id();
            $t->string('document_number', 50)->unique();
            $t->date('transaction_date');
            $t->foreignId('customer_id')->nullable()->constrained()->nullOnDelete();
            $t->enum('method', ['cash', 'bank_transfer', 'card', 'e_money', 'other'])->default('cash');
            $t->foreignId('bank_id')->nullable()->constrained()->nullOnDelete();
            $t->string('reference', 100)->nullable();
            $t->decimal('amount', 18, 2);
            $t->enum('status', ['posted', 'void'])->default('posted');
            $t->string('idempotency_key', 120)->nullable()->unique();
            $t->text('note')->nullable();
            $t->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $t->timestamps();
            $t->index(['customer_id', 'transaction_date']);
        });
        Schema::create('sales_payment_allocations', function (Blueprint $t) {
            $t->id();
            $t->foreignId('sales_payment_id')->constrained()->cascadeOnDelete();
            $t->foreignId('sales_invoice_id')->constrained()->cascadeOnDelete();
            $t->decimal('amount', 18, 2);
            $t->timestamps();
            $t->unique(['sales_payment_id', 'sales_invoice_id'], 'spay_alloc_uq');
        });

        Schema::create('sales_returns', function (Blueprint $t) {
            $t->id();
            $t->string('document_number', 50)->unique();
            $t->date('transaction_date');
            $t->foreignId('customer_id')->nullable()->constrained()->nullOnDelete();
            $t->foreignId('sales_invoice_id')->nullable()->constrained()->nullOnDelete();
            $t->enum('refund_method', ['credit_memo', 'cash', 'e_money', 'bank_transfer'])->default('credit_memo');
            $t->enum('status', ['draft', 'posted', 'void'])->default('draft');
            $t->dateTime('posted_at')->nullable();
            $t->decimal('grand_total', 18, 2)->default(0);
            $t->text('reason')->nullable();
            $t->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $t->timestamps();
        });
        Schema::create('sales_return_items', function (Blueprint $t) {
            $t->id();
            $t->foreignId('sales_return_id')->constrained()->cascadeOnDelete();
            $t->foreignId('sales_invoice_item_id')->nullable()->constrained()->nullOnDelete();
            $t->foreignId('item_id')->constrained();
            $t->foreignId('unit_id')->nullable()->constrained()->nullOnDelete();
            $t->decimal('qty_unit', 18, 4);
            $t->decimal('qty_base', 18, 4);
            $t->decimal('conversion_factor', 18, 6)->default(1);
            $t->decimal('unit_price', 18, 2)->default(0);
            $t->decimal('unit_cogs', 18, 4)->default(0);
            $t->decimal('line_total', 18, 2)->default(0);
            $t->string('serial_numbers', 1000)->nullable();
            $t->timestamps();
        });

        // Customer credit (EXTENSION)
        Schema::create('customer_credits', function (Blueprint $t) {
            $t->id();
            $t->foreignId('customer_id')->constrained()->cascadeOnDelete();
            $t->string('source_type', 100);
            $t->unsignedBigInteger('source_id')->nullable();
            $t->decimal('amount', 18, 2);
            $t->decimal('used_amount', 18, 2)->default(0);
            $t->decimal('available_amount', 18, 2)->default(0);
            $t->string('currency', 10)->default('IDR');
            $t->date('expires_at')->nullable();
            $t->enum('status', ['available', 'partially_used', 'used', 'expired', 'void'])->default('available');
            $t->string('idempotency_key', 120)->nullable()->unique();
            $t->text('notes')->nullable();
            $t->timestamps();
            $t->index(['customer_id', 'status']);
        });
        Schema::create('customer_credit_allocations', function (Blueprint $t) {
            $t->id();
            $t->foreignId('customer_credit_id')->constrained()->cascadeOnDelete();
            $t->foreignId('sales_invoice_id')->constrained()->cascadeOnDelete();
            $t->decimal('amount', 18, 2);
            $t->timestamps();
            $t->unique(['customer_credit_id', 'sales_invoice_id'], 'cc_alloc_uq');
        });
    }

    public function down(): void
    {
        foreach (['customer_credit_allocations','customer_credits','sales_return_items','sales_returns','sales_payment_allocations','sales_payments','sales_invoice_payments','sales_invoice_salespeople','sales_invoice_items','sales_invoices','sales_order_payment_applications','sales_order_payments','sales_order_salespeople','sales_order_items','sales_orders'] as $tbl) {
            Schema::dropIfExists($tbl);
        }
    }
};
