<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('accounts', function (Blueprint $t) {
            $t->id();
            $t->string('code', 50)->unique();
            $t->string('name');
            $t->enum('type', ['asset', 'liability', 'equity', 'revenue', 'cogs', 'expense'])->default('asset');
            $t->enum('normal_balance', ['debit', 'credit'])->default('debit');
            $t->boolean('is_active')->default(true);
            $t->boolean('is_control')->default(false);
            $t->string('subledger_type', 30)->nullable(); // ar, ap, inventory
            $t->text('notes')->nullable();
            $t->timestamps();
            $t->softDeletes();
        });

        Schema::create('account_mappings', function (Blueprint $t) {
            $t->id();
            $t->string('key', 100)->unique(); // sales_cash_receivable, purchase_inventory, etc.
            $t->string('label');
            $t->foreignId('account_id')->constrained();
            $t->text('notes')->nullable();
            $t->timestamps();
        });

        Schema::create('journal_entries', function (Blueprint $t) {
            $t->id();
            $t->string('document_number', 50)->unique();
            $t->date('transaction_date');
            $t->dateTime('posted_at')->nullable();
            $t->string('source_type', 100);
            $t->unsignedBigInteger('source_id')->nullable();
            $t->string('source_number', 100)->nullable();
            $t->enum('status', ['draft', 'posted', 'reversed', 'void'])->default('draft');
            $t->foreignId('reverses_journal_entry_id')->nullable()->constrained('journal_entries')->nullOnDelete();
            $t->foreignId('reversed_by_journal_entry_id')->nullable()->constrained('journal_entries')->nullOnDelete();
            $t->string('idempotency_key', 150)->nullable()->unique();
            $t->text('memo')->nullable();
            $t->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $t->timestamps();
            $t->index(['source_type', 'source_id']);
            $t->index('transaction_date');
        });
        Schema::create('journal_entry_lines', function (Blueprint $t) {
            $t->id();
            $t->foreignId('journal_entry_id')->constrained()->cascadeOnDelete();
            $t->foreignId('account_id')->constrained();
            $t->decimal('debit', 18, 2)->default(0);
            $t->decimal('credit', 18, 2)->default(0);
            $t->text('memo')->nullable();
            $t->timestamps();
            $t->index(['account_id']);
        });

        Schema::create('cash_transactions', function (Blueprint $t) {
            $t->id();
            $t->string('document_number', 50)->unique();
            $t->date('transaction_date');
            $t->enum('type', ['in', 'out', 'transfer']);
            $t->foreignId('account_id')->constrained(); // cash/bank source
            $t->foreignId('counter_account_id')->nullable()->constrained('accounts')->nullOnDelete();
            $t->foreignId('bank_id')->nullable()->constrained()->nullOnDelete();
            $t->foreignId('from_account_id')->nullable()->constrained('accounts')->nullOnDelete();
            $t->foreignId('to_account_id')->nullable()->constrained('accounts')->nullOnDelete();
            $t->decimal('amount', 18, 2);
            $t->string('reference', 100)->nullable();
            $t->enum('status', ['draft', 'posted', 'void'])->default('draft');
            $t->dateTime('posted_at')->nullable();
            $t->string('idempotency_key', 120)->nullable()->unique();
            $t->text('memo')->nullable();
            $t->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $t->timestamps();
        });

        Schema::create('opening_balances', function (Blueprint $t) {
            $t->id();
            $t->foreignId('account_id')->constrained()->cascadeOnDelete();
            $t->foreignId('customer_id')->nullable()->constrained()->nullOnDelete();
            $t->foreignId('supplier_id')->nullable()->constrained()->nullOnDelete();
            $t->date('balance_date');
            $t->decimal('debit', 18, 2)->default(0);
            $t->decimal('credit', 18, 2)->default(0);
            $t->text('notes')->nullable();
            $t->timestamps();
            $t->index(['account_id', 'balance_date']);
        });

        Schema::create('accounting_periods', function (Blueprint $t) {
            $t->id();
            $t->unsignedSmallInteger('year');
            $t->unsignedTinyInteger('month');
            $t->enum('status', ['open', 'closed', 'needs_reprocess'])->default('open');
            $t->dateTime('processed_at')->nullable();
            $t->foreignId('processed_by')->nullable()->constrained('users')->nullOnDelete();
            $t->string('idempotency_key', 120)->nullable()->unique();
            $t->text('notes')->nullable();
            $t->timestamps();
            $t->unique(['year', 'month']);
        });

        Schema::create('period_snapshots', function (Blueprint $t) {
            $t->id();
            $t->foreignId('accounting_period_id')->constrained()->cascadeOnDelete();
            $t->foreignId('account_id')->constrained()->cascadeOnDelete();
            $t->decimal('opening_debit', 18, 2)->default(0);
            $t->decimal('opening_credit', 18, 2)->default(0);
            $t->decimal('movement_debit', 18, 2)->default(0);
            $t->decimal('movement_credit', 18, 2)->default(0);
            $t->decimal('closing_debit', 18, 2)->default(0);
            $t->decimal('closing_credit', 18, 2)->default(0);
            $t->timestamps();
            $t->unique(['accounting_period_id', 'account_id'], 'per_snap_uq');
        });

        Schema::create('period_runs', function (Blueprint $t) {
            $t->id();
            $t->unsignedSmallInteger('year');
            $t->unsignedTinyInteger('month');
            $t->enum('type', ['monthly', 'yearly']);
            $t->enum('status', ['running', 'success', 'failed'])->default('running');
            $t->string('idempotency_key', 150)->nullable()->unique();
            $t->text('error_message')->nullable();
            $t->dateTime('started_at')->nullable();
            $t->dateTime('finished_at')->nullable();
            $t->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $t->timestamps();
            $t->index(['year', 'month', 'type']);
        });
    }

    public function down(): void
    {
        foreach (['period_runs','period_snapshots','accounting_periods','opening_balances','cash_transactions','journal_entry_lines','journal_entries','account_mappings','accounts'] as $tbl) {
            Schema::dropIfExists($tbl);
        }
    }
};
