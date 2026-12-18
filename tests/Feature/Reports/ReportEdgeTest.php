<?php
namespace Tests\Feature\Reports;

use App\Models\Account;
use App\Models\Customer;
use App\Models\OpeningBalance;
use App\Models\SalesInvoice;
use App\Services\ReportService;
use Database\Seeders\DatabaseSeeder;
use Tests\TestCase;

class ReportEdgeTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    private function makeInvoice(Customer $customer, string $number, string $grand, string $due, string $status = 'posted', ?string $outstanding = null): SalesInvoice
    {
        return SalesInvoice::create([
            'document_number' => $number,
            'transaction_date' => '2026-01-01',
            'due_date' => $due,
            'customer_id' => $customer->id,
            'customer_code' => $customer->code,
            'customer_name' => $customer->name,
            'channel' => 'backoffice',
            'status' => $status,
            'posted_at' => $status === 'posted' ? '2026-01-01 10:00:00' : null,
            'grand_total' => $grand,
            'paid_amount' => '0.00',
            'dp_applied_amount' => '0.00',
            'credit_applied_amount' => '0.00',
            'outstanding' => $outstanding ?? $grand,
            'payment_status' => 'unpaid',
            'cogs_amount' => '0.00',
        ]);
    }

    public function test_ar_aging_bucket_boundaries(): void
    {
        $customer = Customer::where('code', 'CUS001')->firstOrFail();
        $cases = [
            'INV-FUTURE' => ['2026-02-20', 'current', 0],
            'INV-TODAY' => ['2026-02-15', 'current', 0],
            'INV-D1' => ['2026-02-14', '1-30', 1],
            'INV-D30' => ['2026-01-16', '1-30', 30],
            'INV-D31' => ['2026-01-15', '31-60', 31],
            'INV-D60' => ['2025-12-17', '31-60', 60],
            'INV-D61' => ['2025-12-16', '61-90', 61],
            'INV-D90' => ['2025-11-17', '61-90', 90],
            'INV-D91' => ['2025-11-16', '>90', 91],
        ];
        foreach (array_keys($cases) as $i => $number) {
            $this->makeInvoice($customer, $number, (string) (100 * ($i + 1)), $cases[$number][0]);
        }
        $this->makeInvoice($customer, 'INV-DRAFT', '999.00', '2026-01-01', 'draft');
        $this->makeInvoice($customer, 'INV-PAID', '888.00', '2026-01-01', 'posted', '0.00');

        $rows = collect(app(ReportService::class)->arAging('2026-02-15'))->keyBy(fn ($r) => $r['invoice']->document_number);

        $this->assertCount(9, $rows);
        $this->assertArrayNotHasKey('INV-DRAFT', $rows->all());
        $this->assertArrayNotHasKey('INV-PAID', $rows->all());
        foreach ($cases as $number => [$due, $bucket, $days]) {
            $this->assertTrue($rows->has($number), "Missing aging row {$number}");
            $this->assertSame($bucket, $rows[$number]['bucket'], "Wrong bucket for {$number}");
            $this->assertSame($days, $rows[$number]['days_overdue'], "Wrong days overdue for {$number}");
        }
    }

    public function test_trial_balance_and_balance_sheet_include_opening_balances(): void
    {
        $asset = Account::where('type', 'asset')->where('is_active', true)->orderBy('code')->firstOrFail();
        $equity = Account::where('type', 'equity')->where('is_active', true)->orderBy('code')->firstOrFail();
        OpeningBalance::create([
            'account_id' => $asset->id,
            'balance_date' => '2025-12-31',
            'debit' => '50000.00',
            'credit' => '0.00',
        ]);
        OpeningBalance::create([
            'account_id' => $equity->id,
            'balance_date' => '2025-12-31',
            'debit' => '0.00',
            'credit' => '50000.00',
        ]);

        $svc = app(ReportService::class);
        $tb = $svc->trialBalance('2026-01-01', '2026-01-31');
        $this->assertTrue($tb['balanced']);
        $assetRow = collect($tb['rows'])->first(fn ($r) => (int) $r['account']->id === (int) $asset->id);
        $this->assertSame('50000.00', $assetRow['debit_balance']);
        $this->assertSame('0.00', $assetRow['credit_balance']);

        $bs = $svc->balanceSheet('2026-01-31');
        $this->assertTrue($bs['balanced']);
        $this->assertSame('50000.00', $bs['assets_total']);
        $this->assertSame('50000.00', $bs['liability_equity_total']);
        $assetLine = collect($bs['assets'])->first(fn ($r) => (int) $r['account']->id === (int) $asset->id);
        $this->assertSame('50000.00', $assetLine['amount']);

        $is = $svc->incomeStatement('2026-01-01', '2026-01-31');
        $this->assertSame('0.00', $is['revenue_total']);
    }
}
