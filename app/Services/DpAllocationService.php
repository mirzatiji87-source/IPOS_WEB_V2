<?php
namespace App\Services;

use App\Models\Customer;
use App\Models\SalesInvoice;
use App\Models\SalesOrderPayment;
use App\Models\SalesOrderPaymentApplication;
use Illuminate\Support\Facades\DB;

/**
 * DP allocation (PROJECT_DESIGN):
 * - DP prioritized by transaction_date, then id
 * - Allocated to invoice FIFO by posted_at, then id
 * - Allocation is deterministic, rebuilt under customer lock; settlement journals are re-synced.
 */
class DpAllocationService
{
    public function __construct(private AccountingIntegrationService $acct) {}

    public function reallocateForCustomer(?int $customerId): void
    {
        if (!$customerId) return;
        DB::transaction(function () use ($customerId) {
            Customer::whereKey($customerId)->lockForUpdate()->first();
            $paymentIds = SalesOrderPayment::where('customer_id', $customerId)->where('status', 'posted')->pluck('id');
            $invoiceIds = SalesInvoice::where('customer_id', $customerId)->where('status', 'posted')->pluck('id');
            if ($paymentIds->isEmpty()) {
                return;
            }

            SalesOrderPaymentApplication::whereIn('sales_order_payment_id', $paymentIds)->delete();
            SalesInvoice::whereIn('id', $invoiceIds)->update(['dp_applied_amount' => '0.00']);

            $payments = SalesOrderPayment::whereIn('id', $paymentIds)
                ->orderBy('transaction_date')->orderBy('id')->get();

            $invoices = SalesInvoice::whereIn('id', $invoiceIds)
                ->orderByRaw('posted_at ASC, id ASC')->lockForUpdate()->get();

            foreach ($payments as $payment) {
                $remaining = (string) $payment->amount;
                foreach ($invoices as $invoice) {
                    if (bccomp($remaining, '0', 2) <= 0) break;
                    $outstanding = bcsub(bcsub((string) $invoice->grand_total, (string) $invoice->paid_amount, 2), bcadd((string) $invoice->dp_applied_amount, (string) $invoice->credit_applied_amount, 2), 2);
                    if (bccomp($outstanding, '0', 2) <= 0) continue;
                    $apply = bccomp($remaining, $outstanding, 2) >= 0 ? $outstanding : $remaining;
                    SalesOrderPaymentApplication::create([
                        'sales_order_payment_id' => $payment->id,
                        'sales_invoice_id' => $invoice->id,
                        'amount' => $apply,
                        'allocation_method' => 'fifo_posted',
                    ]);
                    $invoice->dp_applied_amount = bcadd((string) $invoice->dp_applied_amount, $apply, 2);
                    $remaining = bcsub($remaining, $apply, 2);
                }
            }

            foreach ($invoices as $invoice) {
                $invoice->recalcOutstanding();
                $invoice->refresh();
                $this->acct->syncSalesDpSettlements($invoice);
            }
        });
    }

    public function unallocatedBalance(int $paymentId): string
    {
        $payment = SalesOrderPayment::find($paymentId);
        if (!$payment) return '0.00';
        $applied = '0.00';
        foreach (SalesOrderPaymentApplication::where('sales_order_payment_id', $paymentId)->pluck('amount') as $a) {
            $applied = bcadd($applied, (string) $a, 2);
        }
        return bcsub((string) $payment->amount, $applied, 2);
    }
}
