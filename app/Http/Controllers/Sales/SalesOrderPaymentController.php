<?php
namespace App\Http\Controllers\Sales;

use App\Http\Controllers\Controller;
use App\Models\Bank;
use App\Models\Customer;
use App\Models\SalesOrder;
use App\Models\SalesOrderPayment;
use App\Services\AccountingIntegrationService;
use App\Services\DocumentNumberService;
use App\Services\DpAllocationService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;

class SalesOrderPaymentController extends Controller
{
    public function __construct(private DocumentNumberService $numbers, private DpAllocationService $dp, private AccountingIntegrationService $acct) {}

    public function index(Request $request)
    {
        $this->authorize('sales.view');
        $q = SalesOrderPayment::with(['customer','salesOrder'])->latest();
        return Inertia::render('Sales/OrderPayments', ['payments' => $this->paginateProps($q), 'customers' => Customer::where('is_active', true)->get(), 'orders' => SalesOrder::whereIn('status', ['open'])->latest()->get(), 'banks' => Bank::where('is_active', true)->get()]);
    }

    public function store(Request $request)
    {
        $this->authorize('sales.create');
        $data = $request->validate([
            'transaction_date' => 'required|date',
            'sales_order_id' => 'nullable|exists:sales_orders,id',
            'customer_id' => 'required|exists:customers,id',
            'method' => 'required|in:cash,bank_transfer,card,e_money,other',
            'bank_id' => 'nullable|exists:banks,id',
            'reference' => 'nullable|string|max:100',
            'amount' => 'required|numeric|gt:0',
            'idempotency_key' => 'nullable|string|max:120',
            'note' => 'nullable|string',
        ]);
        $payment = DB::transaction(function () use ($data, $request) {
            Customer::whereKey($data['customer_id'])->lockForUpdate()->first();
            if (!empty($data['idempotency_key'])) {
                $ex = SalesOrderPayment::where('idempotency_key', $data['idempotency_key'])->lockForUpdate()->first();
                if ($ex) {
                    $ex->load('salesOrder');
                    return $ex;
                }
            }
            $so = null;
            if (!empty($data['sales_order_id'])) {
                $so = SalesOrder::whereKey($data['sales_order_id'])->lockForUpdate()->firstOrFail();
                if ((int) $so->customer_id !== (int) $data['customer_id']) {
                    throw ValidationException::withMessages(['sales_order_id' => 'Sales Order bukan milik pelanggan ini.']);
                }
                if (!in_array($so->status, ['open'], true)) {
                    throw ValidationException::withMessages(['sales_order_id' => 'DP hanya dapat dicatat untuk Sales Order berstatus open.']);
                }
            }
            $payment = SalesOrderPayment::create([
                'document_number' => $this->numbers->next('SODP', 'SODP-', 6),
                'transaction_date' => $data['transaction_date'],
                'sales_order_id' => $data['sales_order_id'] ?? null,
                'customer_id' => $data['customer_id'],
                'method' => $data['method'], 'bank_id' => $data['bank_id'] ?? null,
                'reference' => $data['reference'] ?? null,
                'amount' => $data['amount'], 'status' => 'posted',
                'idempotency_key' => $data['idempotency_key'] ?? null,
                'note' => $data['note'] ?? null,
                'created_by' => $request->user()->id,
            ]);
            if ($so) {
                $total = '0.00';
                foreach (SalesOrderPayment::where('sales_order_id', $so->id)->where('status', 'posted')->pluck('amount') as $a) {
                    $total = bcadd($total, (string) $a, 2);
                }
                $so->update(['dp_amount' => $total]);
            }
            $this->acct->salesOrderPaymentPosted($payment);
            $this->dp->reallocateForCustomer((int) $data['customer_id']);
            return $payment;
        });
        return $this->backWith('DP penjualan ' . $payment->document_number . ' tercatat dan teralokasi FIFO.');
    }
}
