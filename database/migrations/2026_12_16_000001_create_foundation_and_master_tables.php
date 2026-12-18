<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $t) {
            $t->boolean('is_active')->default(true)->after('password');
        });

        Schema::create('company_settings', function (Blueprint $t) {
            $t->id();
            $t->string('company_code', 50)->default('MAIN');
            $t->string('name')->nullable();
            $t->string('address', 500)->nullable();
            $t->string('phone', 50)->nullable();
            $t->string('email')->nullable();
            $t->string('npwp', 50)->nullable();
            $t->string('currency', 10)->default('IDR');
            $t->string('timezone', 50)->default('Asia/Jakarta');
            $t->string('logo_path')->nullable();
            $t->string('theme_color', 20)->nullable();
            $t->string('background_path')->nullable();
            $t->json('settings')->nullable();
            $t->timestamps();
        });

        Schema::create('document_sequences', function (Blueprint $t) {
            $t->id();
            $t->string('code', 50)->unique(); // e.g. PO, PUR, SO, INV, SR, PR...
            $t->string('prefix', 30)->default('');
            $t->unsignedBigInteger('current_number')->default(0);
            $t->unsignedInteger('padding')->default(6);
            $t->boolean('reset_yearly')->default(false);
            $t->string('last_period', 10)->nullable();
            $t->timestamps();
        });

        Schema::create('audit_logs', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $t->string('action', 100);
            $t->string('auditable_type')->nullable();
            $t->unsignedBigInteger('auditable_id')->nullable();
            $t->json('old_values')->nullable();
            $t->json('new_values')->nullable();
            $t->string('ip_address', 45)->nullable();
            $t->string('user_agent', 500)->nullable();
            $t->timestamps();
            $t->index(['auditable_type', 'auditable_id']);
            $t->index('created_at');
        });

        Schema::create('brands', function (Blueprint $t) {
            $t->id();
            $t->string('code', 50)->unique();
            $t->string('name');
            $t->boolean('is_active')->default(true);
            $t->timestamps();
            $t->softDeletes();
        });

        Schema::create('categories', function (Blueprint $t) {
            $t->id();
            $t->string('code', 50)->unique();
            $t->string('name');
            $t->boolean('is_active')->default(true);
            $t->timestamps();
            $t->softDeletes();
        });

        Schema::create('units', function (Blueprint $t) {
            $t->id();
            $t->string('code', 50)->unique();
            $t->string('name');
            $t->boolean('is_active')->default(true);
            $t->timestamps();
            $t->softDeletes();
        });

        Schema::create('warehouses', function (Blueprint $t) {
            $t->id();
            $t->string('code', 50)->unique();
            $t->string('name');
            $t->string('address', 500)->nullable();
            $t->boolean('is_active')->default(true);
            $t->boolean('is_default')->default(false);
            $t->timestamps();
            $t->softDeletes();
        });

        Schema::create('banks', function (Blueprint $t) {
            $t->id();
            $t->string('code', 50)->unique();
            $t->string('name');
            $t->string('account_number', 100)->nullable();
            $t->string('account_name')->nullable();
            $t->string('branch')->nullable();
            $t->boolean('is_active')->default(true);
            $t->timestamps();
            $t->softDeletes();
        });

        Schema::create('taxes', function (Blueprint $t) {
            $t->id();
            $t->string('code', 50);
            $t->string('name');
            $t->decimal('rate_percent', 8, 4);
            $t->date('effective_from');
            $t->date('effective_to')->nullable();
            $t->boolean('is_active')->default(true);
            $t->text('notes')->nullable();
            $t->timestamps();
            $t->index(['code', 'effective_from']);
        });

        Schema::create('suppliers', function (Blueprint $t) {
            $t->id();
            $t->string('code', 50)->unique();
            $t->string('name');
            $t->string('contact_person')->nullable();
            $t->string('phone', 50)->nullable();
            $t->string('email')->nullable();
            $t->string('address', 1000)->nullable();
            $t->string('npwp', 50)->nullable();
            $t->decimal('credit_limit', 18, 2)->nullable();
            $t->unsignedInteger('payment_term_days')->default(0);
            $t->decimal('opening_balance', 18, 2)->default(0); // opening AP
            $t->boolean('is_active')->default(true);
            $t->timestamps();
            $t->softDeletes();
        });

        Schema::create('customer_groups', function (Blueprint $t) {
            $t->id();
            $t->string('code', 50)->unique();
            $t->string('name');
            $t->decimal('discount_percent', 8, 4)->default(0);
            $t->string('price_level', 50)->nullable();
            $t->boolean('is_active')->default(true);
            $t->timestamps();
            $t->softDeletes();
        });

        Schema::create('salespeople', function (Blueprint $t) {
            $t->id();
            $t->string('code', 50)->unique();
            $t->string('name');
            $t->string('phone', 50)->nullable();
            $t->string('email')->nullable();
            $t->json('commission_config')->nullable(); // BLOCKED formula; structure only
            $t->boolean('is_active')->default(true);
            $t->timestamps();
            $t->softDeletes();
        });

        Schema::create('customers', function (Blueprint $t) {
            $t->id();
            $t->string('code', 50)->unique();
            $t->string('name');
            $t->foreignId('customer_group_id')->nullable()->constrained('customer_groups')->nullOnDelete();
            $t->string('phone', 50)->nullable();
            $t->string('email')->nullable();
            $t->string('address', 1000)->nullable();
            $t->string('npwp', 50)->nullable();
            $t->decimal('credit_limit', 18, 2)->nullable();
            $t->decimal('opening_balance', 18, 2)->default(0); // opening AR
            $t->decimal('point_balance', 18, 2)->default(0);
            $t->foreignId('default_salesperson_id')->nullable()->constrained('salespeople')->nullOnDelete();
            $t->boolean('is_active')->default(true);
            $t->timestamps();
            $t->softDeletes();
        });

        Schema::create('items', function (Blueprint $t) {
            $t->id();
            $t->string('code', 50)->unique();
            $t->string('barcode', 100)->nullable()->unique();
            $t->string('name');
            $t->enum('type', ['INV', 'SRV', 'NON-INV', 'ASM'])->default('INV');
            $t->foreignId('brand_id')->nullable()->constrained()->nullOnDelete();
            $t->foreignId('category_id')->nullable()->constrained()->nullOnDelete();
            $t->foreignId('base_unit_id')->nullable()->constrained('units')->nullOnDelete();
            $t->foreignId('purchase_unit_id')->nullable()->constrained('units')->nullOnDelete();
            $t->foreignId('sale_unit_id')->nullable()->constrained('units')->nullOnDelete();
            $t->decimal('min_stock', 18, 4)->default(0);
            $t->decimal('cost_price', 18, 2)->default(0); // master reference only, NOT historical HPP source
            $t->decimal('sale_price', 18, 2)->default(0);
            $t->boolean('is_serialized')->default(false);
            $t->boolean('earn_points')->default(true);
            $t->text('datasheet')->nullable();
            $t->string('image_path')->nullable();
            $t->string('tax_code', 50)->nullable();
            $t->boolean('is_active')->default(true);
            $t->timestamps();
            $t->softDeletes();
        });

        Schema::create('unit_conversions', function (Blueprint $t) {
            $t->id();
            $t->foreignId('item_id')->constrained()->cascadeOnDelete();
            $t->foreignId('from_unit_id')->constrained('units');
            $t->foreignId('to_unit_id')->constrained('units');
            $t->decimal('factor', 18, 6); // 1 from = factor to (base)
            $t->timestamps();
            $t->unique(['item_id', 'from_unit_id', 'to_unit_id']);
        });

        Schema::create('item_prices', function (Blueprint $t) {
            $t->id();
            $t->foreignId('item_id')->constrained()->cascadeOnDelete();
            $t->foreignId('unit_id')->nullable()->constrained()->nullOnDelete();
            $t->decimal('min_qty', 18, 4)->nullable(); // qty-based tier
            $t->string('level', 50)->nullable(); // level-based
            $t->decimal('price', 18, 2);
            $t->boolean('is_active')->default(true);
            $t->timestamps();
            $t->index(['item_id', 'level']);
        });

        Schema::create('item_discount_tiers', function (Blueprint $t) {
            $t->id();
            $t->foreignId('item_id')->constrained()->cascadeOnDelete();
            $t->decimal('min_qty', 18, 4)->default(0);
            $t->decimal('discount_percent', 8, 4);
            $t->unsignedInteger('sequence')->default(1); // applied in order: 10+5+2 style
            $t->timestamps();
            $t->index(['item_id', 'sequence']);
        });

        Schema::create('discount_periods', function (Blueprint $t) {
            $t->id();
            $t->foreignId('item_id')->constrained()->cascadeOnDelete();
            $t->date('start_date');
            $t->date('end_date');
            $t->decimal('discount_percent', 8, 4);
            $t->boolean('is_active')->default(true);
            $t->timestamps();
        });

        Schema::create('serial_numbers', function (Blueprint $t) {
            $t->id();
            $t->foreignId('item_id')->constrained()->cascadeOnDelete();
            $t->foreignId('warehouse_id')->nullable()->constrained()->nullOnDelete();
            $t->string('serial_number', 100);
            $t->enum('status', ['in_stock', 'sold', 'returned', 'scrapped'])->default('in_stock');
            $t->string('source_type', 100)->nullable();
            $t->unsignedBigInteger('source_id')->nullable();
            $t->string('sold_type', 100)->nullable();
            $t->unsignedBigInteger('sold_id')->nullable();
            $t->timestamps();
            $t->unique(['item_id', 'serial_number']);
            $t->index('status');
        });

        Schema::create('point_settings', function (Blueprint $t) {
            $t->id();
            $t->boolean('earn_enabled')->default(false);
            $t->decimal('earn_per_amount', 18, 4)->nullable(); // BLOCKED default: null until spec
            $t->decimal('earn_amount_basis', 18, 2)->nullable();
            $t->decimal('redeem_value_per_point', 18, 2)->nullable(); // BLOCKED default
            $t->integer('expiry_days')->nullable(); // BLOCKED default
            $t->timestamps();
        });

        Schema::create('point_transactions', function (Blueprint $t) {
            $t->id();
            $t->foreignId('customer_id')->constrained()->cascadeOnDelete();
            $t->enum('type', ['earn', 'redeem', 'adjust', 'reverse', 'expire']);
            $t->decimal('points', 18, 2); // signed
            $t->decimal('balance_after', 18, 2);
            $t->string('source_type', 100)->nullable();
            $t->unsignedBigInteger('source_id')->nullable();
            $t->string('idempotency_key', 100)->nullable()->unique();
            $t->text('note')->nullable();
            $t->timestamps();
            $t->index(['customer_id', 'created_at']);
        });
    }

    public function down(): void
    {
        foreach (['point_transactions','point_settings','serial_numbers','discount_periods','item_discount_tiers','item_prices','unit_conversions','items','customers','salespeople','customer_groups','suppliers','taxes','banks','warehouses','units','categories','brands','audit_logs','document_sequences','company_settings'] as $tbl) {
            Schema::dropIfExists($tbl);
        }
        Schema::table('users', fn (Blueprint $t) => $t->dropColumn('is_active'));
    }
};
