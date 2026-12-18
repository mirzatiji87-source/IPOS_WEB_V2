<?php
namespace App\Services;

use App\Models\JournalEntry;
use App\Models\Purchase;
use App\Models\PurchaseReturn;
use App\Models\SalesInvoice;
use App\Models\SalesInvoicePayment;
use App\Models\SalesOrderPayment;
use App\Models\SalesPayment;
use App\Models\SalesReturn;
use App\Models\SupplierPayment;
use App\Models\SupplierPaymentAllocation;
use Illuminate\Validation\ValidationException;

/**
 * Auto-journal per account mapping. Fails loud if a required mapping is missing.
 * Journals are idempotent via keys. Accrual basis: AR/AP recognised on invoice/purchase,
 * cash/bank settled separately, DP and credit memo held as customer/supplier advances.
 */
class AccountingIntegrationService
{
    public function __construct(private JournalService $journal) {}

    private function acct(string $key): int { return $this->journal->accountFor($key); }

    private function firstMapped(array $keys): ?int
    {
        foreach ($keys as $k) {
            if ($this->journal->hasMapping($k)) return $this->acct($k);
        }
        return null;
    }

    private function requireMapped(string $label, array $keys): int
    {
        $id = $this->firstMapped($keys);
        if ($id === null) {
            throw ValidationException::withMessages(['mapping' => "Mapping {$label} belum diatur. Posting ditolak."]);
        }
        return $id;
    }

    public function purchasePosted(Purchase $purchase): void
    {
        if (!$this->journal->hasMapping('purchase_inventory')) return;
        $inv = $this->acct('purchase_inventory');
        $vatIn = $this->journal->hasMapping('purchase_vat_input') ? $this->acct('purchase_vat_input') : null;
        $ap = $this->acct('purchase_accounts_payable');

        $grand = (string) $purchase->grand_total;
        $tax = (string) $purchase->tax_amount;
        $net = bcsub($grand, $tax, 2);
        $lines = [];
        if (bccomp($net, '0', 2) !== 0) {
            $lines[] = ['account_id' => $inv, 'debit' => $net, 'credit' => '0.00'];
        }
        if (bccomp($tax, '0', 2) > 0) {
            if (!$vatIn) throw ValidationException::withMessages(['mapping' => 'Mapping purchase_vat_input belum diatur.']);
            $lines[] = ['account_id' => $vatIn, 'debit' => $tax, 'credit' => '0.00'];
        }
        $lines[] = ['account_id' => $ap, 'debit' => '0.00', 'credit' => $grand];
        $this->journal->post('Purchase', $purchase->id, $purchase->document_number, (string) $purchase->transaction_date->format('Y-m-d'), $lines, 'purchase:' . $purchase->id, 'Pembelian ' . $purchase->document_number, $purchase->created_by ? (int) $purchase->created_by : null);
    }

    public function purchaseReturnPosted(PurchaseReturn $ret): void
    {
        if (!$this->journal->hasMapping('purchase_return_payable')) return;
        $ret->loadMissing('items');
        $ap = $this->acct('purchase_return_payable');
        $inv = $this->acct('purchase_inventory');
        $vatIn = $this->journal->hasMapping('purchase_vat_input') ? $this->acct('purchase_vat_input') : null;

        $net = '0.00';
        foreach ($ret->items as $it) {
            $net = bcadd($net, bcmul((string) $it->qty_base, (string) $it->unit_cost, 2), 2);
        }
        $grand = (string) $ret->grand_total;
        $tax = bcsub($grand, $net, 2);
        if (bccomp($tax, '0', 2) < 0) $tax = '0.00';
        $lines = [];
        if (bccomp($net, '0', 2) > 0) {
            $lines[] = ['account_id' => $inv, 'debit' => '0.00', 'credit' => $net];
        }
        if (bccomp($tax, '0', 2) > 0) {
            if (!$vatIn) throw ValidationException::withMessages(['mapping' => 'Mapping purchase_vat_input belum diatur.']);
            $lines[] = ['account_id' => $vatIn, 'debit' => '0.00', 'credit' => $tax];
        }
        $lines[] = ['account_id' => $ap, 'debit' => $grand, 'credit' => '0.00'];
        $this->journal->post('PurchaseReturn', $ret->id, $ret->document_number, (string) $ret->transaction_date->format('Y-m-d'), $lines, 'preturn:' . $ret->id, 'Retur beli ' . $ret->document_number);
    }

    public function supplierPaymentPosted(SupplierPayment $payment): void
    {
        $advance = $this->requireMapped('purchase_supplier_advance', ['purchase_supplier_advance']);
        $cashKey = $payment->method === 'cash' ? 'supplier_payment_cash' : 'supplier_payment_bank';
        $cash = $this->requireMapped($cashKey, [$cashKey, 'supplier_payment_cash']);
        $amount = (string) $payment->amount;
        $this->journal->post('SupplierPayment', $payment->id, $payment->document_number, (string) $payment->transaction_date->format('Y-m-d'), [
            ['account_id' => $advance, 'debit' => $amount, 'credit' => '0.00'],
            ['account_id' => $cash, 'debit' => '0.00', 'credit' => $amount],
        ], 'suppay:' . $payment->id, 'Pembayaran supplier ' . $payment->document_number);
    }

    public function syncPurchaseDpSettlements(Purchase $purchase): void
    {
        if (!$this->journal->hasMapping('purchase_supplier_advance')) return;
        $ap = $this->acct('purchase_accounts_payable');
        $adv = $this->acct('purchase_supplier_advance');
        $paymentIds = SupplierPaymentAllocation::where('purchase_id', $purchase->id)->pluck('supplier_payment_id')->unique();
        $target = '0.00';
        $latestPaymentDate = null;
        foreach (SupplierPayment::whereIn('id', $paymentIds)->where('status', 'posted')->get() as $pay) {
            $payAlloc = '0.00';
            foreach (SupplierPaymentAllocation::where('supplier_payment_id', $pay->id)->where('purchase_id', $purchase->id)->pluck('amount') as $a) {
                $payAlloc = bcadd($payAlloc, (string) $a, 2);
            }
            $target = bcadd($target, $payAlloc, 2);
            $d = (string) $pay->transaction_date->format('Y-m-d');
            if ($latestPaymentDate === null || $d > $latestPaymentDate) $latestPaymentDate = $d;
        }
        $settled = $this->effectiveSettled('PurchasePaymentSettlement', $purchase->id, $ap);
        $delta = bcsub($target, $settled, 2);
        if (bccomp($delta, '0', 2) === 0) return;

        $date = (string) $purchase->transaction_date->format('Y-m-d');
        if ($latestPaymentDate !== null && $latestPaymentDate > $date) $date = $latestPaymentDate;
        if (bccomp($delta, '0', 2) > 0) {
            $lines = [
                ['account_id' => $ap, 'debit' => $delta, 'credit' => '0.00'],
                ['account_id' => $adv, 'debit' => '0.00', 'credit' => $delta],
            ];
        } else {
            $back = bcmul($delta, '-1', 2);
            $lines = [
                ['account_id' => $adv, 'debit' => $back, 'credit' => '0.00'],
                ['account_id' => $ap, 'debit' => '0.00', 'credit' => $back],
            ];
        }
        $this->journal->post('PurchasePaymentSettlement', $purchase->id, $purchase->document_number, $date, $lines, 'purchase-settle:' . $purchase->id . ':to:' . $target, 'Pelunasan DP pembelian ' . $purchase->document_number);
    }

    public function syncPurchaseSettlementsForPo(int $poId): void
    {
        foreach (Purchase::where('purchase_order_id', $poId)->pluck('id') as $pid) {
            $p = Purchase::find($pid);
            if ($p) $this->syncPurchaseDpSettlements($p);
        }
    }

    public function syncPurchaseSettlementsForPayment(SupplierPayment $payment): void
    {
        $purchaseIds = SupplierPaymentAllocation::where('supplier_payment_id', $payment->id)->pluck('purchase_id')->unique();
        foreach ($purchaseIds as $pid) {
            $p = Purchase::find($pid);
            if ($p) $this->syncPurchaseDpSettlements($p);
        }
        if ($payment->purchase_order_id) $this->syncPurchaseSettlementsForPo((int) $payment->purchase_order_id);
    }

    public function salesPosted(SalesInvoice $invoice): void
    {
        if (!$this->journal->hasMapping('sales_revenue')) return;
        $revenue = $this->acct('sales_revenue');
        $ar = $this->acct('sales_accounts_receivable');
        $vatOut = $this->journal->hasMapping('sales_vat_output') ? $this->acct('sales_vat_output') : null;

        $grand = (string) $invoice->grand_total;
        $tax = (string) $invoice->tax_amount;
        $netRevenue = bcsub($grand, $tax, 2);
        $lines = [['account_id' => $ar, 'debit' => $grand, 'credit' => '0.00']];
        if (bccomp($netRevenue, '0', 2) !== 0) {
            $lines[] = ['account_id' => $revenue, 'debit' => '0.00', 'credit' => $netRevenue];
        }
        if (bccomp($tax, '0', 2) > 0) {
            if (!$vatOut) throw ValidationException::withMessages(['mapping' => 'Mapping sales_vat_output belum diatur.']);
            $lines[] = ['account_id' => $vatOut, 'debit' => '0.00', 'credit' => $tax];
        }
        $this->journal->post('SalesInvoice', $invoice->id, $invoice->document_number, (string) $invoice->transaction_date->format('Y-m-d'), $lines, 'sale:' . $invoice->id, 'Penjualan ' . $invoice->document_number, $invoice->created_by ? (int) $invoice->created_by : null);

        if (bccomp((string) $invoice->cogs_amount, '0', 2) > 0) {
            $cogsAcct = $this->requireMapped('sales_cogs', ['sales_cogs']);
            $invAcct = $this->requireMapped('sales_inventory', ['sales_inventory', 'purchase_inventory']);
            $this->journal->post('SalesInvoiceCOGS', $invoice->id, $invoice->document_number, (string) $invoice->transaction_date->format('Y-m-d'), [
                ['account_id' => $cogsAcct, 'debit' => (string) $invoice->cogs_amount, 'credit' => '0.00'],
                ['account_id' => $invAcct, 'debit' => '0.00', 'credit' => (string) $invoice->cogs_amount],
            ], 'cogs:' . $invoice->id, 'HPP ' . $invoice->document_number, $invoice->created_by ? (int) $invoice->created_by : null);
        }
    }

    public function salesInvoicePaymentPosted(SalesInvoice $invoice): void
    {
        if (!$this->journal->hasMapping('sales_accounts_receivable') && !$this->journal->hasMapping('sales_receipt_receivable')) return;
        $payments = SalesInvoicePayment::where('sales_invoice_id', $invoice->id)->get();
        $ar = $this->requireMapped('sales_accounts_receivable', ['sales_accounts_receivable', 'sales_receipt_receivable']);
        $cashAcct = $this->requireMapped('sales_receipt_cash', ['sales_receipt_cash', 'sales_cash']);
        $bankAcct = $this->firstMapped(['sales_receipt_bank', 'sales_receipt_cash', 'sales_cash']) ?? $cashAcct;
        $cash = '0.00'; $bank = '0.00';
        foreach ($payments as $p) {
            if ($p->method === 'cash') $cash = bcadd($cash, (string) $p->amount, 2);
            else $bank = bcadd($bank, (string) $p->amount, 2);
        }
        $total = bcadd($cash, $bank, 2);
        $pointsValue = bcsub((string) $invoice->paid_amount, $total, 2);
        if (bccomp($pointsValue, '0', 2) < 0) $pointsValue = '0.00';
        if (bccomp(bcadd($total, $pointsValue, 2), '0', 2) <= 0) return;
        $lines = [];
        if (bccomp($cash, '0', 2) > 0) $lines[] = ['account_id' => $cashAcct, 'debit' => $cash, 'credit' => '0.00'];
        if (bccomp($bank, '0', 2) > 0) $lines[] = ['account_id' => $bankAcct, 'debit' => $bank, 'credit' => '0.00'];
        if (bccomp($pointsValue, '0', 2) > 0) {
            $pointsAcct = $this->requireMapped('sales_points_redeem', ['sales_points_redeem']);
            $lines[] = ['account_id' => $pointsAcct, 'debit' => $pointsValue, 'credit' => '0.00'];
        }
        $lines[] = ['account_id' => $ar, 'debit' => '0.00', 'credit' => bcadd($total, $pointsValue, 2)];
        $this->journal->post('SalesInvoiceDirectPayment', $invoice->id, $invoice->document_number, (string) $invoice->transaction_date->format('Y-m-d'), $lines, 'sale-direct:' . $invoice->id, 'Pembayaran langsung ' . $invoice->document_number, $invoice->created_by ? (int) $invoice->created_by : null);
    }

    public function salesOrderPaymentPosted(SalesOrderPayment $payment): void
    {
        $advance = $this->requireMapped('sales_customer_advance', ['sales_customer_advance']);
        $cashKey = $payment->method === 'cash' ? 'sales_receipt_cash' : 'sales_receipt_bank';
        $cashAcct = $this->requireMapped($cashKey, [$cashKey, 'sales_receipt_cash', 'sales_cash']);
        $amount = (string) $payment->amount;
        $this->journal->post('SalesOrderPayment', $payment->id, $payment->document_number, (string) $payment->transaction_date->format('Y-m-d'), [
            ['account_id' => $cashAcct, 'debit' => $amount, 'credit' => '0.00'],
            ['account_id' => $advance, 'debit' => '0.00', 'credit' => $amount],
        ], 'sodp:' . $payment->id, 'Uang muka penjualan ' . $payment->document_number, $payment->created_by ? (int) $payment->created_by : null);
    }

    public function syncSalesDpSettlements(SalesInvoice $invoice): void
    {
        if (!$this->journal->hasMapping('sales_customer_advance')) return;
        $ar = $this->requireMapped('sales_accounts_receivable', ['sales_accounts_receivable', 'sales_receipt_receivable']);
        $adv = $this->acct('sales_customer_advance');
        $target = bcadd((string) $invoice->dp_applied_amount, '0', 2);
        $settled = $this->effectiveSettled('SalesDpSettlement', $invoice->id, $adv);
        $delta = bcsub($target, $settled, 2);
        if (bccomp($delta, '0', 2) === 0) return;
        $date = (string) $invoice->transaction_date->format('Y-m-d');
        if (bccomp($delta, '0', 2) > 0) {
            $lines = [
                ['account_id' => $adv, 'debit' => $delta, 'credit' => '0.00'],
                ['account_id' => $ar, 'debit' => '0.00', 'credit' => $delta],
            ];
        } else {
            $back = bcmul($delta, '-1', 2);
            $lines = [
                ['account_id' => $ar, 'debit' => $back, 'credit' => '0.00'],
                ['account_id' => $adv, 'debit' => '0.00', 'credit' => $back],
            ];
        }
        $this->journal->post('SalesDpSettlement', $invoice->id, $invoice->document_number, $date, $lines, 'sales-dp-settle:' . $invoice->id . ':to:' . $target, 'Pemakaian DP penjualan ' . $invoice->document_number, $invoice->created_by ? (int) $invoice->created_by : null);
    }

    public function syncSalesCreditSettlements(SalesInvoice $invoice): void
    {
        if (!$this->journal->hasMapping('sales_customer_credit')) return;
        $ar = $this->requireMapped('sales_accounts_receivable', ['sales_accounts_receivable', 'sales_receipt_receivable']);
        $credit = $this->acct('sales_customer_credit');
        $target = bcadd((string) $invoice->credit_applied_amount, '0', 2);
        $settled = $this->effectiveSettled('SalesCreditSettlement', $invoice->id, $credit);
        $delta = bcsub($target, $settled, 2);
        if (bccomp($delta, '0', 2) === 0) return;
        $date = (string) $invoice->transaction_date->format('Y-m-d');
        if (bccomp($delta, '0', 2) > 0) {
            $lines = [
                ['account_id' => $credit, 'debit' => $delta, 'credit' => '0.00'],
                ['account_id' => $ar, 'debit' => '0.00', 'credit' => $delta],
            ];
        } else {
            $back = bcmul($delta, '-1', 2);
            $lines = [
                ['account_id' => $ar, 'debit' => $back, 'credit' => '0.00'],
                ['account_id' => $credit, 'debit' => '0.00', 'credit' => $back],
            ];
        }
        $this->journal->post('SalesCreditSettlement', $invoice->id, $invoice->document_number, $date, $lines, 'sales-credit-settle:' . $invoice->id . ':to:' . $target, 'Pemakaian kredit pelanggan ' . $invoice->document_number, $invoice->created_by ? (int) $invoice->created_by : null);
    }

    public function syncSalesSettlements(SalesInvoice $invoice): void
    {
        $this->syncSalesDpSettlements($invoice);
        $this->syncSalesCreditSettlements($invoice);
    }

    public function salesPaymentPosted(SalesPayment $payment): void
    {
        if (!$this->journal->hasMapping('sales_receipt_receivable') && !$this->journal->hasMapping('sales_accounts_receivable')) return;
        $ar = $this->requireMapped('sales_receipt_receivable', ['sales_receipt_receivable', 'sales_accounts_receivable']);
        $cashKey = $payment->method === 'cash' ? 'sales_receipt_cash' : 'sales_receipt_bank';
        $cash = $this->requireMapped($cashKey, [$cashKey, 'sales_receipt_cash', 'sales_cash']);
        $this->journal->post('SalesPayment', $payment->id, $payment->document_number, (string) $payment->transaction_date->format('Y-m-d'), [
            ['account_id' => $cash, 'debit' => (string) $payment->amount, 'credit' => '0.00'],
            ['account_id' => $ar, 'debit' => '0.00', 'credit' => (string) $payment->amount],
        ], 'salpay:' . $payment->id, 'Pembayaran penjualan ' . $payment->document_number, $payment->created_by ? (int) $payment->created_by : null);
    }

    public function salesReturnPosted(SalesReturn $ret): void
    {
        if (!$this->journal->hasMapping('sales_return_revenue')) return;
        $ret->loadMissing('items.salesInvoiceItem');
        $rev = $this->acct('sales_return_revenue');
        $vatOut = $this->journal->hasMapping('sales_vat_output') ? $this->acct('sales_vat_output') : null;

        $tax = '0.00';
        foreach ($ret->items as $it) {
            $lineTotal = (string) $it->line_total;
            if ($it->salesInvoiceItem) {
                $orig = $it->salesInvoiceItem;
                $origTotal = (string) $orig->line_total;
                $origTax = (string) $orig->tax_amount;
                if (bccomp($origTotal, '0', 2) > 0 && bccomp($origTax, '0', 2) > 0) {
                    $lineTax = bcdiv(bcmul($lineTotal, $origTax, 2), $origTotal, 2);
                    if (bccomp($lineTax, $lineTotal, 2) > 0) $lineTax = $lineTotal;
                    $tax = bcadd($tax, $lineTax, 2);
                }
            }
        }
        $grand = (string) $ret->grand_total;
        $net = bcsub($grand, $tax, 2);
        if (bccomp($net, '0', 2) < 0) { $net = '0.00'; $tax = $grand; }

        if ($ret->refund_method === 'credit_memo') {
            $creditAcct = $this->requireMapped('sales_customer_credit', ['sales_customer_credit']);
        } elseif ($ret->refund_method === 'cash') {
            $creditAcct = $this->requireMapped('sales_refund_cash', ['sales_refund_cash', 'sales_receipt_cash', 'sales_cash']);
        } else {
            $creditAcct = $this->requireMapped('sales_refund_bank', ['sales_refund_bank', 'sales_receipt_bank', 'sales_receipt_cash', 'sales_cash']);
        }

        $lines = [];
        if (bccomp($net, '0', 2) > 0) $lines[] = ['account_id' => $rev, 'debit' => $net, 'credit' => '0.00'];
        if (bccomp($tax, '0', 2) > 0) {
            if (!$vatOut) throw ValidationException::withMessages(['mapping' => 'Mapping sales_vat_output belum diatur.']);
            $lines[] = ['account_id' => $vatOut, 'debit' => $tax, 'credit' => '0.00'];
        }
        $lines[] = ['account_id' => $creditAcct, 'debit' => '0.00', 'credit' => $grand];
        $this->journal->post('SalesReturn', $ret->id, $ret->document_number, (string) $ret->transaction_date->format('Y-m-d'), $lines, 'sret:' . $ret->id, 'Retur jual ' . $ret->document_number, $ret->created_by ? (int) $ret->created_by : null);

        $cogsAmt = '0.00';
        foreach ($ret->items as $it) {
            $cogsAmt = bcadd($cogsAmt, bcmul((string) $it->qty_base, (string) $it->unit_cogs, 2), 2);
        }
        if (bccomp($cogsAmt, '0', 2) > 0) {
            $cogsReverse = $this->requireMapped('sales_return_cogs', ['sales_return_cogs', 'sales_cogs']);
            $invAcct = $this->requireMapped('sales_inventory', ['sales_inventory', 'purchase_inventory']);
            $this->journal->post('SalesReturnCOGS', $ret->id, $ret->document_number, (string) $ret->transaction_date->format('Y-m-d'), [
                ['account_id' => $invAcct, 'debit' => $cogsAmt, 'credit' => '0.00'],
                ['account_id' => $cogsReverse, 'debit' => '0.00', 'credit' => $cogsAmt],
            ], 'sretcogs:' . $ret->id, 'Reversal HPP ' . $ret->document_number, $ret->created_by ? (int) $ret->created_by : null);
        }
    }

    public function stockAdjustment(string $sourceType, int $sourceId, string $date, string $amount, bool $isIncrease, ?int $userId = null): void
    {
        if (bccomp($amount, '0', 2) <= 0) return;
        $inv = $this->firstMapped(['stock_adjustment_inventory', 'purchase_inventory', 'sales_inventory']);
        $adj = $this->firstMapped(['stock_adjustment_expense']);
        if (!$inv || !$adj) return;
        if ($isIncrease) {
            $lines = [['account_id' => $inv, 'debit' => $amount, 'credit' => '0.00'], ['account_id' => $adj, 'debit' => '0.00', 'credit' => $amount]];
        } else {
            $lines = [['account_id' => $adj, 'debit' => $amount, 'credit' => '0.00'], ['account_id' => $inv, 'debit' => '0.00', 'credit' => $amount]];
        }
        $this->journal->post($sourceType, $sourceId, null, $date, $lines, 'stockadj:' . $sourceType . ':' . $sourceId, 'Penyesuaian stok ' . $sourceType, $userId);
    }

    private function effectiveSettled(string $sourceType, int $sourceId, int $accountId): string
    {
        $entryIds = JournalEntry::where('source_type', $sourceType)->where('source_id', $sourceId)->where('status', 'posted')->pluck('id');
        if ($entryIds->isEmpty()) return '0.00';
        $debit = '0.00'; $credit = '0.00';
        foreach (\App\Models\JournalEntryLine::whereIn('journal_entry_id', $entryIds)->where('account_id', $accountId)->get() as $l) {
            $debit = bcadd($debit, (string) $l->debit, 2);
            $credit = bcadd($credit, (string) $l->credit, 2);
        }
        return bcsub($debit, $credit, 2);
    }
}
