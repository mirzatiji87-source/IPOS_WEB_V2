<?php
namespace Tests\Feature\Accounting;

use App\Models\Customer;
use App\Models\Item;
use App\Models\JournalEntry;
use App\Services\JournalService;
use App\Services\StockService;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class AccountingTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
        $this->user = \App\Models\User::where('email', 'admin@ipos.local')->firstOrFail();
    }
    private $user;

    public function test_unbalanced_journal_rejected(): void
    {
        $svc = app(JournalService::class);
        $acc = \App\Models\Account::where('code', '1111')->firstOrFail();
        $this->expectException(ValidationException::class);
        $svc->post('Manual', 1, null, '2026-01-01', [
            ['account_id' => $acc->id, 'debit' => '100.00'],
            ['account_id' => $acc->id, 'credit' => '90.00'],
        ]);
    }

    public function test_sales_journal_balanced(): void
    {
        $customer = Customer::firstOrFail();
        $item = Item::where('code', 'ITM001')->firstOrFail();
        app(StockService::class)->stockIn($item, null, '10', '7000', 'Seed', 1, '2026-01-01 00:00:00');
        $this->actingAs($this->user)->post('/sales/invoices', [
            'transaction_date' => '2026-01-02', 'customer_id' => $customer->id, 'channel' => 'backoffice',
            'items' => [['item_id' => $item->id, 'qty_unit' => 1, 'unit_price' => 10000]],
        ])->assertRedirect();
        $entries = JournalEntry::where('status', 'posted')->with('lines')->get();
        $this->assertNotEmpty($entries);
        foreach ($entries as $e) {
            $d = '0.00'; $c = '0.00';
            foreach ($e->lines as $l) { $d = bcadd($d, (string) $l->debit, 2); $c = bcadd($c, (string) $l->credit, 2); }
            $this->assertSame($d, $c, "Jurnal {$e->document_number} tidak seimbang");
        }
    }

    public function test_journal_idempotency_no_double(): void
    {
        $svc = app(JournalService::class);
        $a1 = \App\Models\Account::where('code', '1111')->firstOrFail();
        $a2 = \App\Models\Account::where('code', '4111')->firstOrFail();
        $lines = [['account_id' => $a1->id, 'debit' => '1000.00'], ['account_id' => $a2->id, 'credit' => '1000.00']];
        $e1 = $svc->post('Manual', 99, null, '2026-01-01', $lines, 'idem-test-1');
        $e2 = $svc->post('Manual', 99, null, '2026-01-01', $lines, 'idem-test-1');
        $this->assertSame($e1->id, $e2->id);
        $this->assertSame(1, JournalEntry::where('idempotency_key', 'idem-test-1')->count());
    }

    public function test_cash_transfer_no_revenue(): void
    {
        $kas = \App\Models\Account::where('code', '1111')->firstOrFail();
        $bank = \App\Models\Account::where('code', '1112')->firstOrFail();
        $this->actingAs($this->user)->post('/accounting/cash', [
            'transaction_date' => '2026-01-02', 'type' => 'transfer', 'account_id' => $kas->id,
            'from_account_id' => $kas->id, 'to_account_id' => $bank->id, 'amount' => 5000,
        ])->assertRedirect();
        $je = JournalEntry::where('source_type', 'CashTransaction')->latest()->first();
        $this->assertNotNull($je);
        $acctIds = $je->lines->pluck('account_id')->all();
        $this->assertEqualsCanonicalizing([$kas->id, $bank->id], $acctIds);
    }

    public function test_closed_period_blocks_posting(): void
    {
        \App\Models\AccountingPeriod::create(['year' => 2026, 'month' => 1, 'status' => 'closed']);
        $svc = app(JournalService::class);
        $a = \App\Models\Account::where('code', '1111')->firstOrFail();
        $this->expectException(ValidationException::class);
        $svc->post('Manual', 1, null, '2026-01-15', [['account_id' => $a->id, 'debit' => '100.00'], ['account_id' => $a->id, 'credit' => '100.00']]);
    }
}
