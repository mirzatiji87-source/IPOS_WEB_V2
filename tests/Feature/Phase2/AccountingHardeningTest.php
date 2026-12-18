<?php
namespace Tests\Feature\Phase2;

use App\Models\Account;
use App\Models\AccountMapping;
use App\Models\AccountingPeriod;
use App\Models\CashTransaction;
use App\Models\OpeningBalance;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Tests\TestCase;

class AccountingHardeningTest extends TestCase
{
    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
        $this->admin = User::where('email', 'admin@ipos.local')->firstOrFail();
    }

    private function makeAccount(string $code): Account
    {
        return Account::create([
            'code' => $code,
            'name' => 'Test Account ' . $code,
            'type' => 'asset',
            'normal_balance' => 'debit',
            'is_active' => true,
            'is_control' => false,
        ]);
    }

    public function test_referenced_account_cannot_be_deactivated_and_unused_account_can(): void
    {
        $account = $this->makeAccount('9901');
        AccountMapping::create(['key' => 'phase2.test,' . $account->id, 'label' => 'Test Mapping', 'account_id' => $account->id]);

        $this->actingAs($this->admin)->delete("/accounting/accounts/{$account->id}")->assertRedirect();
        $this->assertTrue($account->fresh()->is_active);
        $this->assertDatabaseHas('account_mappings', ['account_id' => $account->id]);

        AccountMapping::where('account_id', $account->id)->delete();
        $this->actingAs($this->admin)->delete("/accounting/accounts/{$account->id}")->assertRedirect();
        $this->assertFalse($account->fresh()->is_active);
    }

    public function test_mapping_update_requires_accounting_update_permission(): void
    {
        $kasir = User::where('email', 'kasir@ipos.local')->firstOrFail();
        $account = $this->makeAccount('9902');
        $before = AccountMapping::count();

        $this->actingAs($kasir)->post('/accounting/mappings', [
            'key' => 'phase2.permission',
            'label' => 'Permission Test',
            'account_id' => $account->id,
        ])->assertForbidden();

        $this->assertSame($before, AccountMapping::count());
    }

    public function test_transfer_to_same_account_rejected_without_side_effects(): void
    {
        $account = $this->makeAccount('9903');
        $before = CashTransaction::count();

        $this->actingAs($this->admin)->post('/accounting/cash', [
            'transaction_date' => '2026-01-03',
            'type' => 'transfer',
            'account_id' => $account->id,
            'from_account_id' => $account->id,
            'to_account_id' => $account->id,
            'amount' => 5000,
        ])->assertSessionHasErrors('to_account_id');

        $this->assertSame($before, CashTransaction::count());
    }

    public function test_opening_balance_rejects_zero_both_sides_and_duplicate(): void
    {
        $account = $this->makeAccount('9904');

        $this->actingAs($this->admin)->post('/accounting/openings', [
            'account_id' => $account->id, 'balance_date' => '2026-01-01', 'debit' => 0, 'credit' => 0,
        ])->assertSessionHasErrors('debit');

        $this->actingAs($this->admin)->post('/accounting/openings', [
            'account_id' => $account->id, 'balance_date' => '2026-01-01', 'debit' => 100, 'credit' => 50,
        ])->assertSessionHasErrors('debit');
        $this->assertSame(0, OpeningBalance::where('account_id', $account->id)->count());

        $this->actingAs($this->admin)->post('/accounting/openings', [
            'account_id' => $account->id, 'balance_date' => '2026-01-01', 'debit' => 100, 'credit' => 0,
        ])->assertRedirect()->assertSessionHasNoErrors();
        $this->assertSame(1, OpeningBalance::where('account_id', $account->id)->count());

        $this->actingAs($this->admin)->post('/accounting/openings', [
            'account_id' => $account->id, 'balance_date' => '2026-01-01', 'debit' => 0, 'credit' => 50,
        ])->assertSessionHasErrors('balance_date');
        $this->assertSame(1, OpeningBalance::where('account_id', $account->id)->count());
    }

    public function test_period_index_does_not_create_periods(): void
    {
        $before = AccountingPeriod::count();
        $this->actingAs($this->admin)->get('/process-data/periods')->assertOk();
        $this->assertSame($before, AccountingPeriod::count());
    }

    public function test_monthly_processing_requires_strict_sequence(): void
    {
        AccountingPeriod::create(['year' => 2026, 'month' => 1, 'status' => 'open']);

        $this->actingAs($this->admin)->post('/process-data/monthly', ['year' => 2026, 'month' => 2])
            ->assertSessionHasErrors('period');

        $this->actingAs($this->admin)->post('/process-data/monthly', ['year' => 2026, 'month' => 1])
            ->assertRedirect()->assertSessionHasNoErrors();
        $this->actingAs($this->admin)->post('/process-data/monthly', ['year' => 2026, 'month' => 2])
            ->assertRedirect()->assertSessionHasNoErrors();

        $this->assertSame('closed', AccountingPeriod::where('year', 2026)->where('month', 2)->value('status'));
    }

    public function test_reprocess_requires_existing_closed_period(): void
    {
        $this->actingAs($this->admin)->post('/process-data/reprocess', ['year' => 2026, 'month' => 1])
            ->assertSessionHasErrors('period');

        AccountingPeriod::create(['year' => 2026, 'month' => 1, 'status' => 'closed']);
        $this->actingAs($this->admin)->post('/process-data/reprocess', ['year' => 2026, 'month' => 1])
            ->assertRedirect()->assertSessionHasNoErrors();

        $this->assertSame('needs_reprocess', AccountingPeriod::where('year', 2026)->where('month', 1)->value('status'));
    }
}
