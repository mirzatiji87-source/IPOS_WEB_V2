<?php
namespace App\Services;

use App\Models\Purchase;
use App\Models\PurchaseOrder;
use App\Models\Supplier;
use App\Models\SupplierPayment;
use App\Models\SupplierPaymentAllocation;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PurchaseService
{
    public function __construct(private DocumentNumberService $numbers) {}

    public function availableDpForPo(PurchaseOrder $po): string
    {
        $paid = '0.00';
        foreach (SupplierPayment::where('purchase_order_id', $po->id)->where('status', 'posted')->pluck('amount') as $a) {
            $paid = bcadd($paid, (string) $a, 2);
        }
        $applied = '0.00';
        foreach (SupplierPaymentAllocation::whereHas('supplierPayment', fn ($q) => $q->where('purchase_order_id', $po->id)->where('status', 'posted'))->pluck('amount') as $a) {
            $applied = bcadd($applied, (string) $a, 2);
        }
        return bcsub($paid, $applied, 2);
    }

    /**
     * Allocate purchase DP FIFO when purchase is posted.
     * Rebuilds allocations for the PO deterministically ordered by payment date/id and purchase posted_at/id.
     */
    public function allocateDp(Purchase $purchase): void
    {
        if (!$purchase->purchase_order_id) return;
        DB::transaction(function () use ($purchase) {
            $this->rebuildPoAllocations((int) $purchase->purchase_order_id);
        });
    }

    private function rebuildPoAllocations(int $poId): void
    {
        $po = PurchaseOrder::whereKey($poId)->lockForUpdate()->first();
        if (!$po) return;
        $dpPayments = SupplierPayment::where('purchase_order_id', $poId)->where('status', 'posted')
            ->orderBy('transaction_date')->orderBy('id')->lockForUpdate()->get();
        $purchases = Purchase::where('purchase_order_id', $poId)->where('status', 'posted')
            ->orderByRaw('posted_at ASC, id ASC')->lockForUpdate()->get();

        $dpIds = $dpPayments->pluck('id');
        $purIds = $purchases->pluck('id');
        if ($dpIds->isNotEmpty() && $purIds->isNotEmpty()) {
            SupplierPaymentAllocation::whereIn('supplier_payment_id', $dpIds)->whereIn('purchase_id', $purIds)->delete();
        }

        foreach ($purchases as $p) {
            $this->recalcPurchasePaid($p);
        }
        foreach ($purchases as $p) {
            $p->refresh();
        }

        foreach ($dpPayments as $dp) {
            $allocated = '0.00';
            foreach (SupplierPaymentAllocation::where('supplier_payment_id', $dp->id)->pluck('amount') as $a) {
                $allocated = bcadd($allocated, (string) $a, 2);
            }
            $remaining = bcsub((string) $dp->amount, $allocated, 2);
            foreach ($purchases as $p) {
                if (bccomp($remaining, '0', 2) <= 0) break;
                $outstanding = bcsub((string) $p->grand_total, (string) $p->paid_amount, 2);
                if (bccomp($outstanding, '0', 2) <= 0) continue;
                $apply = bccomp($remaining, $outstanding, 2) >= 0 ? $outstanding : $remaining;
                SupplierPaymentAllocation::create(['supplier_payment_id' => $dp->id, 'purchase_id' => $p->id, 'amount' => $apply]);
                $this->recalcPurchasePaid($p);
                $p->refresh();
                $remaining = bcsub($remaining, $apply, 2);
            }
        }

        $dpTotal = '0.00';
        foreach ($dpPayments as $dp) $dpTotal = bcadd($dpTotal, (string) $dp->amount, 2);
        $po->dp_amount = $dpTotal;
        $po->save();
    }

    private function recalcPurchasePaid(Purchase $purchase): void
    {
        $paid = '0.00';
        foreach (SupplierPaymentAllocation::where('purchase_id', $purchase->id)->whereHas('supplierPayment', fn ($q) => $q->where('status', 'posted'))->pluck('amount') as $a) {
            $paid = bcadd($paid, (string) $a, 2);
        }
        $purchase->paid_amount = $paid;
        if (bccomp($paid, '0', 2) <= 0) {
            $purchase->payment_status = 'unpaid';
        } elseif (bccomp($paid, (string) $purchase->grand_total, 2) >= 0) {
            $purchase->payment_status = 'paid';
        } else {
            $purchase->payment_status = 'partial';
        }
        $purchase->save();
    }

    public function createPayment(array $data, ?int $userId = null): SupplierPayment
    {
        $amount = (string) $data['amount'];
        if (bccomp($amount, '0', 2) <= 0) {
            throw ValidationException::withMessages(['amount' => 'Jumlah pembayaran harus > 0.']);
        }
        return DB::transaction(function () use ($data, $userId, $amount) {
            Supplier::whereKey($data['supplier_id'])->lockForUpdate()->first();
            if (!empty($data['idempotency_key'])) {
                $ex = SupplierPayment::where('idempotency_key', $data['idempotency_key'])->lockForUpdate()->first();
                if ($ex) return $ex;
            }
            if (!empty($data['purchase_order_id'])) {
                $po = PurchaseOrder::whereKey($data['purchase_order_id'])->lockForUpdate()->firstOrFail();
                if ((int) $po->supplier_id !== (int) $data['supplier_id']) {
                    throw ValidationException::withMessages(['purchase_order_id' => 'PO bukan milik supplier ini.']);
                }
                if (in_array($po->status, ['cancelled', 'closed'], true)) {
                    throw ValidationException::withMessages(['purchase_order_id' => 'PO sudah dibatalkan/ditutup.']);
                }
            }

            $payment = SupplierPayment::create([
                'document_number' => $this->numbers->next('SPAY', 'SPAY-', 6),
                'transaction_date' => $data['transaction_date'],
                'supplier_id' => $data['supplier_id'],
                'purchase_order_id' => $data['purchase_order_id'] ?? null,
                'method' => $data['method'] ?? 'cash',
                'bank_id' => $data['bank_id'] ?? null,
                'reference' => $data['reference'] ?? null,
                'amount' => $amount,
                'status' => 'posted',
                'idempotency_key' => $data['idempotency_key'] ?? null,
                'note' => $data['note'] ?? null,
                'created_by' => $userId,
            ]);

            if (!empty($data['purchase_order_id'])) {
                $this->rebuildPoAllocations((int) $data['purchase_order_id']);
            } elseif (!empty($data['allocations'])) {
                $totalAlloc = '0.00';
                $seen = [];
                foreach ($data['allocations'] as $alloc) {
                    $pid = (int) $alloc['purchase_id'];
                    if (isset($seen[$pid])) {
                        throw ValidationException::withMessages(['allocations' => 'Purchase duplikat dalam alokasi.']);
                    }
                    $seen[$pid] = true;
                    $purchase = Purchase::whereKey($pid)->lockForUpdate()->firstOrFail();
                    if ((int) $purchase->supplier_id !== (int) $data['supplier_id']) {
                        throw ValidationException::withMessages(['allocations' => 'Tagihan bukan milik supplier ini.']);
                    }
                    if ($purchase->status !== 'posted') {
                        throw ValidationException::withMessages(['allocations' => 'Tagihan belum diposting.']);
                    }
                    $allocAmt = (string) $alloc['amount'];
                    $out = bcsub((string) $purchase->grand_total, (string) $purchase->paid_amount, 2);
                    if (bccomp($allocAmt, $out, 2) > 0) {
                        throw ValidationException::withMessages(['allocations' => 'Alokasi melebihi outstanding tagihan.']);
                    }
                    SupplierPaymentAllocation::create(['supplier_payment_id' => $payment->id, 'purchase_id' => $purchase->id, 'amount' => $allocAmt]);
                    $this->recalcPurchasePaid($purchase);
                    $totalAlloc = bcadd($totalAlloc, $allocAmt, 2);
                }
                if (bccomp($totalAlloc, $amount, 2) > 0) {
                    throw ValidationException::withMessages(['amount' => 'Total alokasi melebihi pembayaran.']);
                }
            } else {
                $remaining = $amount;
                $purchases = Purchase::where('supplier_id', $data['supplier_id'])->where('status', 'posted')
                    ->orderByRaw('posted_at ASC, id ASC')->lockForUpdate()->get();
                foreach ($purchases as $p) {
                    if (bccomp($remaining, '0', 2) <= 0) break;
                    $out = bcsub((string) $p->grand_total, (string) $p->paid_amount, 2);
                    if (bccomp($out, '0', 2) <= 0) continue;
                    $apply = bccomp($remaining, $out, 2) >= 0 ? $out : $remaining;
                    SupplierPaymentAllocation::create(['supplier_payment_id' => $payment->id, 'purchase_id' => $p->id, 'amount' => $apply]);
                    $this->recalcPurchasePaid($p);
                    $remaining = bcsub($remaining, $apply, 2);
                }
            }

            return $payment;
        });
    }
}
