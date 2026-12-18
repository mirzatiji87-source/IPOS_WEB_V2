<?php
namespace Tests\Feature\Sales;

use App\Models\Customer;
use App\Models\SalesInvoice;
use App\Models\SalesPayment;
use App\Models\SalesPaymentAllocation;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class SalesPaymentAllocationTest extends TestCase
{
    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
        $this->admin = User::where('email', 'admin@ipos.local')->firstOrFail();
    }

    private function makeInvoice(Customer $customer, string $grand, string $postedAt, string $number): SalesInvoice
    {
        return SalesInvoice::create([
            'document_number' => $number,
            'transaction_date' => substr($postedAt, 0, 10),
            'customer_id' => $customer->id,
            'customer_code' => $customer->code,
            'customer_name' => $customer->name,
            'channel' => 'backoffice',
            'status' => 'posted',
            'posted_at' => $postedAt,
            'grand_total' => $grand,
            'paid_amount' => '0.00',
            'dp_applied_amount' => '0.00',
            'credit_applied_amount' => '0.00',
            'outstanding' => $grand,
            'payment_status' => 'unpaid',
            'cogs_amount' => '0.00',
            'created_by' => $this->admin->id,
        ]);
    }

    private function secondCustomer(): Customer
    {
        return Customer::create(['code' => 'CUS002', 'name' => 'Pelanggan Kedua', 'is_active' => true]);
    }

    public function test_auto_allocation_only_allocates_same_customer_fifo(): void
    {
        $customerA = Customer::where('code', 'CUS001')->firstOrFail();
        $customerB = $this->secondCustomer();
        $invA = $this->makeInvoice($customerA, '10000.00', '2025-12-31 10:00:00', 'INV-A-1');
        $invB1 = $this->makeInvoice($customerB, '10000.00', '2026-01-01 10:00:00', 'INV-B-1');
        $invB2 = $this->makeInvoice($customerB, '10000.00', '2026-01-02 10:00:00', 'INV-B-2');

        $this->actingAs($this->admin)->post('/sales/payments', [
            'transaction_date' => '2026-01-03',
            'customer_id' => $customerB->id,
            'method' => 'cash',
            'amount' => 15000,
        ])->assertRedirect()->assertSessionHasNoErrors();

        $payment = SalesPayment::firstOrFail();
        $this->assertSame((int) $customerB->id, (int) $payment->customer_id);
        $this->assertSame(2, SalesPaymentAllocation::where('sales_payment_id', $payment->id)->count());
        $this->assertSame('10000.00', (string) $invB1->fresh()->paid_amount);
        $this->assertSame('0.00', (string) $invB1->fresh()->outstanding);
        $this->assertSame('5000.00', (string) $invB2->fresh()->paid_amount);
        $this->assertSame('5000.00', (string) $invB2->fresh()->outstanding);
        $this->assertSame('0.00', (string) $invA->fresh()->paid_amount);
        $this->assertSame('10000.00', (string) $invA->fresh()->outstanding);
        $this->assertSame(0, SalesPaymentAllocation::where('sales_invoice_id', $invA->id)->count());
    }

    public function test_auto_allocation_requires_customer(): void
    {
        $customer = Customer::where('code', 'CUS001')->firstOrFail();
        $invoice = $this->makeInvoice($customer, '10000.00', '2026-01-01 10:00:00', 'INV-A-1');

        $this->actingAs($this->admin)->post('/sales/payments', [
            'transaction_date' => '2026-01-03',
            'method' => 'cash',
            'amount' => 5000,
        ])->assertSessionHasErrors('customer_id');

        $this->assertDatabaseCount('sales_payments', 0);
        $this->assertDatabaseCount('sales_payment_allocations', 0);
        $this->assertSame('0.00', (string) $invoice->fresh()->paid_amount);
    }

    public function test_explicit_allocation_rejects_other_customer_and_does_not_reduce_it(): void
    {
        $customerA = Customer::where('code', 'CUS001')->firstOrFail();
        $customerB = $this->secondCustomer();
        $invA = $this->makeInvoice($customerA, '10000.00', '2026-01-01 10:00:00', 'INV-A-1');
        $invB = $this->makeInvoice($customerB, '10000.00', '2026-01-02 10:00:00', 'INV-B-1');

        $this->actingAs($this->admin)->post('/sales/payments', [
            'transaction_date' => '2026-01-03',
            'customer_id' => $customerA->id,
            'method' => 'cash',
            'amount' => 5000,
            'allocations' => [['sales_invoice_id' => $invB->id, 'amount' => 5000]],
        ])->assertSessionHasErrors('allocations');

        $this->assertDatabaseCount('sales_payments', 0);
        $this->assertDatabaseCount('sales_payment_allocations', 0);
        $this->assertSame('0.00', (string) $invA->fresh()->paid_amount);
        $this->assertSame('0.00', (string) $invB->fresh()->paid_amount);
        $this->assertSame('10000.00', (string) $invB->fresh()->outstanding);

        $this->actingAs($this->admin)->post('/sales/payments', [
            'transaction_date' => '2026-01-03',
            'customer_id' => $customerB->id,
            'method' => 'cash',
            'amount' => 4000,
            'allocations' => [['sales_invoice_id' => $invB->id, 'amount' => 4000]],
        ])->assertRedirect()->assertSessionHasNoErrors();
        $this->assertSame('4000.00', (string) $invB->fresh()->paid_amount);
        $this->assertSame('6000.00', (string) $invB->fresh()->outstanding);
        $this->assertSame('0.00', (string) $invA->fresh()->paid_amount);
    }

    public function test_explicit_allocation_without_header_customer_derives_and_rejects_mixed_customers(): void
    {
        $customerA = Customer::where('code', 'CUS001')->firstOrFail();
        $customerB = $this->secondCustomer();
        $invA = $this->makeInvoice($customerA, '10000.00', '2026-01-01 10:00:00', 'INV-A-1');
        $invB = $this->makeInvoice($customerB, '10000.00', '2026-01-02 10:00:00', 'INV-B-1');

        $this->actingAs($this->admin)->post('/sales/payments', [
            'transaction_date' => '2026-01-03',
            'method' => 'cash',
            'amount' => 2500,
            'allocations' => [['sales_invoice_id' => $invA->id, 'amount' => 2500]],
        ])->assertRedirect()->assertSessionHasNoErrors();

        $payment = SalesPayment::firstOrFail();
        $this->assertSame((int) $customerA->id, (int) $payment->customer_id);
        $this->assertSame('2500.00', (string) $invA->fresh()->paid_amount);

        $countBefore = SalesPayment::count();
        $this->actingAs($this->admin)->post('/sales/payments', [
            'transaction_date' => '2026-01-04',
            'method' => 'cash',
            'amount' => 4000,
            'allocations' => [
                ['sales_invoice_id' => $invA->id, 'amount' => 2000],
                ['sales_invoice_id' => $invB->id, 'amount' => 2000],
            ],
        ])->assertSessionHasErrors('allocations');

        $this->assertSame($countBefore, SalesPayment::count());
        $this->assertSame('2500.00', (string) $invA->fresh()->paid_amount);
        $this->assertSame('0.00', (string) $invB->fresh()->paid_amount);
        $this->assertSame(0, SalesPaymentAllocation::where('sales_invoice_id', $invB->id)->count());
    }

    public function test_sales_payment_requires_sales_create_permission(): void
    {
        Role::findOrCreate('viewer_only_sales')->syncPermissions(['sales.view']);
        $viewer = User::create([
            'name' => 'Viewer Sales', 'email' => 'viewer-sales@test.local',
            'password' => Hash::make('password123'), 'is_active' => true,
        ]);
        $viewer->assignRole('viewer_only_sales');
        $customer = Customer::where('code', 'CUS001')->firstOrFail();
        $invoice = $this->makeInvoice($customer, '10000.00', '2026-01-01 10:00:00', 'INV-A-1');

        $this->actingAs($viewer)->post('/sales/payments', [
            'transaction_date' => '2026-01-03',
            'customer_id' => $customer->id,
            'method' => 'cash',
            'amount' => 1000,
        ])->assertForbidden();

        $this->assertDatabaseCount('sales_payments', 0);
        $this->assertSame('0.00', (string) $invoice->fresh()->paid_amount);
    }

    public function test_auto_payment_exceeding_total_outstanding_is_rejected_without_side_effects(): void
    {
        $customer = Customer::where('code', 'CUS001')->firstOrFail();
        $invoice = $this->makeInvoice($customer, '10000.00', '2026-01-01 10:00:00', 'INV-A-1');

        $this->actingAs($this->admin)->post('/sales/payments', [
            'transaction_date' => '2026-01-03',
            'customer_id' => $customer->id,
            'method' => 'cash',
            'amount' => 12000,
        ])->assertSessionHasErrors('amount');

        $this->assertDatabaseCount('sales_payments', 0);
        $this->assertDatabaseCount('sales_payment_allocations', 0);
        $this->assertSame('0.00', (string) $invoice->fresh()->paid_amount);
        $this->assertSame('10000.00', (string) $invoice->fresh()->outstanding);
    }

    public function test_auto_payment_without_outstanding_invoice_is_rejected(): void
    {
        $customer = Customer::where('code', 'CUS001')->firstOrFail();

        $this->actingAs($this->admin)->post('/sales/payments', [
            'transaction_date' => '2026-01-03',
            'customer_id' => $customer->id,
            'method' => 'cash',
            'amount' => 1000,
        ])->assertSessionHasErrors('amount');

        $this->assertDatabaseCount('sales_payments', 0);
        $this->assertDatabaseCount('sales_payment_allocations', 0);
    }

    public function test_explicit_allocation_must_equal_payment_amount(): void
    {
        $customer = Customer::where('code', 'CUS001')->firstOrFail();
        $invoice = $this->makeInvoice($customer, '10000.00', '2026-01-01 10:00:00', 'INV-A-1');

        $this->actingAs($this->admin)->post('/sales/payments', [
            'transaction_date' => '2026-01-03',
            'customer_id' => $customer->id,
            'method' => 'cash',
            'amount' => 6000,
            'allocations' => [['sales_invoice_id' => $invoice->id, 'amount' => 5000]],
        ])->assertSessionHasErrors('amount');

        $this->assertDatabaseCount('sales_payments', 0);
        $this->assertDatabaseCount('sales_payment_allocations', 0);
        $this->assertSame('0.00', (string) $invoice->fresh()->paid_amount);
    }

    public function test_explicit_allocation_exceeding_invoice_outstanding_is_rejected(): void
    {
        $customer = Customer::where('code', 'CUS001')->firstOrFail();
        $invoice = $this->makeInvoice($customer, '10000.00', '2026-01-01 10:00:00', 'INV-A-1');

        $this->actingAs($this->admin)->post('/sales/payments', [
            'transaction_date' => '2026-01-03',
            'customer_id' => $customer->id,
            'method' => 'cash',
            'amount' => 12000,
            'allocations' => [['sales_invoice_id' => $invoice->id, 'amount' => 12000]],
        ])->assertSessionHasErrors('allocations');

        $this->assertDatabaseCount('sales_payments', 0);
        $this->assertDatabaseCount('sales_payment_allocations', 0);
        $this->assertSame('0.00', (string) $invoice->fresh()->paid_amount);
        $this->assertSame('10000.00', (string) $invoice->fresh()->outstanding);
    }
}
