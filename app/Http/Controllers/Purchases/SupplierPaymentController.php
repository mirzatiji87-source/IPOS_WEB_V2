<?php
namespace App\Http\Controllers\Purchases;

use App\Http\Controllers\Controller;
use App\Models\Bank;
use App\Models\PurchaseOrder;
use App\Models\Supplier;
use App\Models\SupplierPayment;
use App\Services\AccountingIntegrationService;
use App\Services\PurchaseService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;

class SupplierPaymentController extends Controller
{
    public function __construct(private PurchaseService $svc, private AccountingIntegrationService $acct) {}

    public function index(Request $request)
    {
        $this->authorize('purchases.view');
        $q = SupplierPayment::with('supplier')->when($request->search, fn ($qq) => $qq->where('document_number', 'like', "%{$request->search}%"));
        return Inertia::render('Purchases/SupplierPayments', ['payments' => $this->paginateProps($q->latest()), 'suppliers' => Supplier::where('is_active', true)->get(), 'orders' => PurchaseOrder::whereIn('status', ['open','partially_received'])->latest()->get(), 'banks' => Bank::where('is_active', true)->get(), 'filters' => $request->only('search')]);
    }

    public function store(Request $request)
    {
        $this->authorize('purchases.create');
        $data = $request->validate([
            'transaction_date' => 'required|date',
            'supplier_id' => 'required|exists:suppliers,id',
            'purchase_order_id' => 'nullable|exists:purchase_orders,id',
            'method' => 'required|in:cash,bank_transfer,card,e_money,other',
            'bank_id' => 'nullable|exists:banks,id',
            'reference' => 'nullable|string|max:100',
            'amount' => 'required|numeric|gt:0',
            'idempotency_key' => 'nullable|string|max:120',
            'note' => 'nullable|string',
            'allocations' => 'nullable|array',
            'allocations.*.purchase_id' => 'required_with:allocations|exists:purchases,id',
            'allocations.*.amount' => 'required_with:allocations|numeric|gt:0',
        ]);
        $payment = DB::transaction(function () use ($data, $request) {
            $payment = $this->svc->createPayment($data, $request->user()->id);
            $payment->load('allocations');
            $this->acct->supplierPaymentPosted($payment);
            $this->acct->syncPurchaseSettlementsForPayment($payment);
            return $payment;
        });
        return $this->backWith('Pembayaran hutang ' . $payment->document_number . ' tercatat.');
    }
}
