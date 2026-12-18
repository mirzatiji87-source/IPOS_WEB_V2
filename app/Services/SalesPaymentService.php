<?php
namespace App\Services;

use App\Models\Customer;
use App\Models\SalesInvoice;
use App\Models\SalesPayment;
use App\Models\SalesPaymentAllocation;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class SalesPaymentService
{
    public function __construct(private DocumentNumberService $numbers) {}

    private function outstanding(SalesInvoice $invoice): string
    {
        return bcsub(
            bcsub((string) $invoice->grand_total, (string) $invoice->paid_amount, 2),
            bcadd((string) $invoice->dp_applied_amount, (string) $invoice->credit_applied_amount, 2),
            2
        );
    }

    public function create(array $data, ?int $userId = null): SalesPayment
    {
        $amount = (string) $data['amount'];
        if (bccomp($amount, '0', 2) <= 0) {
            throw ValidationException::withMessages(['amount' => 'Jumlah pembayaran harus > 0.']);
        }
        return DB::transaction(function () use ($data, $userId, $amount) {
            $hasAllocations = !empty($data['allocations']);
            $customerId = !empty($data['customer_id']) ? (int) $data['customer_id'] : null;

            if ($hasAllocations && $customerId === null) {
                $firstKey = array_key_first($data['allocations']);
                $firstAllocation = $data['allocations'][$firstKey] ?? [];
                $firstInvoice = SalesInvoice::find((int) ($firstAllocation['sales_invoice_id'] ?? 0));
                if (!$firstInvoice || !$firstInvoice->customer_id) {
                    throw ValidationException::withMessages(['allocations' => 'Alokasi eksplisit membutuhkan invoice dengan pelanggan yang jelas.']);
                }
                $customerId = (int) $firstInvoice->customer_id;
            }

            if ($customerId === null) {
                throw ValidationException::withMessages(['customer_id' => 'Pembayaran tanpa alokasi eksplisit wajib memilih pelanggan.']);
            }

            $customer = Customer::whereKey($customerId)->lockForUpdate()->first();
            if (!$customer) {
                throw ValidationException::withMessages(['customer_id' => 'Pelanggan pembayaran tidak ditemukan.']);
            }

            if (!empty($data['idempotency_key'])) {
                $ex = SalesPayment::where('idempotency_key', $data['idempotency_key'])->lockForUpdate()->first();
                if ($ex) return $ex;
            }

            $payment = SalesPayment::create([
                'document_number' => $this->numbers->next('SPAYC', 'SPAY-', 6),
                'transaction_date' => $data['transaction_date'],
                'customer_id' => $customerId,
                'method' => $data['method'] ?? 'cash',
                'bank_id' => $data['bank_id'] ?? null,
                'reference' => $data['reference'] ?? null,
                'amount' => $amount,
                'status' => 'posted',
                'idempotency_key' => $data['idempotency_key'] ?? null,
                'note' => $data['note'] ?? null,
                'created_by' => $userId,
            ]);

            $remaining = $amount;
            if ($hasAllocations) {
                $seen = [];
                foreach ($data['allocations'] as $alloc) {
                    $iid = (int) $alloc['sales_invoice_id'];
                    if (isset($seen[$iid])) {
                        throw ValidationException::withMessages(['allocations' => 'Invoice duplikat dalam alokasi.']);
                    }
                    $seen[$iid] = true;
                    $allocAmt = (string) $alloc['amount'];
                    if (bccomp($allocAmt, '0', 2) <= 0) {
                        throw ValidationException::withMessages(['allocations' => 'Nominal alokasi harus > 0.']);
                    }
                    $invoice = SalesInvoice::whereKey($iid)->lockForUpdate()->firstOrFail();
                    if ($invoice->status !== 'posted') {
                        throw ValidationException::withMessages(['allocations' => 'Invoice belum diposting.']);
                    }
                    if (!$invoice->customer_id || (int) $invoice->customer_id !== $customerId) {
                        throw ValidationException::withMessages(['allocations' => 'Invoice bukan milik pelanggan ini.']);
                    }
                    $out = $this->outstanding($invoice);
                    if (bccomp($allocAmt, $out, 2) > 0) {
                        throw ValidationException::withMessages(['allocations' => 'Alokasi melebihi outstanding invoice.']);
                    }
                    SalesPaymentAllocation::create(['sales_payment_id' => $payment->id, 'sales_invoice_id' => $invoice->id, 'amount' => $allocAmt]);
                    $invoice->paid_amount = bcadd((string) $invoice->paid_amount, $allocAmt, 2);
                    $invoice->recalcOutstanding();
                    $remaining = bcsub($remaining, $allocAmt, 2);
                }
                if (bccomp($remaining, '0', 2) != 0) {
                    throw ValidationException::withMessages(['amount' => 'Total alokasi harus sama dengan jumlah pembayaran.']);
                }
            } else {
                $invoices = SalesInvoice::where('status', 'posted')
                    ->where('customer_id', $customerId)
                    ->orderByRaw('posted_at ASC, id ASC')->lockForUpdate()->get();
                foreach ($invoices as $inv) {
                    if (bccomp($remaining, '0', 2) <= 0) break;
                    if (!$inv->customer_id || (int) $inv->customer_id !== $customerId) {
                        throw ValidationException::withMessages(['allocations' => 'Invoice bukan milik pelanggan ini.']);
                    }
                    $out = $this->outstanding($inv);
                    if (bccomp($out, '0', 2) <= 0) continue;
                    $apply = bccomp($remaining, $out, 2) >= 0 ? $out : $remaining;
                    SalesPaymentAllocation::create(['sales_payment_id' => $payment->id, 'sales_invoice_id' => $inv->id, 'amount' => $apply]);
                    $inv->paid_amount = bcadd((string) $inv->paid_amount, $apply, 2);
                    $inv->recalcOutstanding();
                    $remaining = bcsub($remaining, $apply, 2);
                }
                if (bccomp($remaining, '0', 2) > 0) {
                    throw ValidationException::withMessages(['amount' => 'Pembayaran melebihi total outstanding pelanggan.']);
                }
            }
            return $payment;
        });
    }
}
