<?php
namespace App\Http\Controllers\Sales;

use App\Http\Controllers\Controller;
use App\Models\Bank;
use App\Models\Customer;
use App\Models\SalesPayment;
use App\Services\AccountingIntegrationService;
use App\Services\SalesPaymentService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;

class SalesPaymentController extends Controller
{
    public function __construct(private SalesPaymentService $svc, private AccountingIntegrationService $acct) {}

    public function index(Request $request)
    {
        $this->authorize('sales.view');
        $q = SalesPayment::with('customer')->latest();
        return Inertia::render('Sales/Payments', ['payments' => $this->paginateProps($q), 'customers' => Customer::where('is_active', true)->get(), 'banks' => Bank::where('is_active', true)->get()]);
    }

    public function store(Request $request)
    {
        $this->authorize('sales.create');
        $data = $request->validate([
            'transaction_date' => 'required|date',
            'customer_id' => 'nullable|required_without:allocations|exists:customers,id',
            'method' => 'required|in:cash,bank_transfer,card,e_money,other',
            'bank_id' => 'nullable|exists:banks,id',
            'reference' => 'nullable|string|max:100',
            'amount' => 'required|numeric|gt:0',
            'idempotency_key' => 'nullable|string|max:120',
            'note' => 'nullable|string',
            'allocations' => 'nullable|array|min:1',
            'allocations.*.sales_invoice_id' => 'required|exists:sales_invoices,id',
            'allocations.*.amount' => 'required|numeric|gt:0',
        ]);
        $payment = DB::transaction(function () use ($data, $request) {
            $payment = $this->svc->create($data, $request->user()->id);
            $this->acct->salesPaymentPosted($payment);
            return $payment;
        });
        return $this->backWith('Pembayaran piutang ' . $payment->document_number . ' tercatat.');
    }
}
