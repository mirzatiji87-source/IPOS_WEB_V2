<?php
namespace App\Http\Controllers\Sales;

use App\Http\Controllers\Controller;
use App\Models\Customer;
use App\Models\Item;
use App\Models\SalesOrder;
use App\Models\SalesOrderItem;
use App\Models\SalesOrderSalesperson;
use App\Models\Salesperson;
use App\Models\Warehouse;
use App\Services\DocumentNumberService;
use App\Services\Money;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;

class SalesOrderController extends Controller
{
    public function __construct(private DocumentNumberService $numbers) {}

    public function index(Request $request)
    {
        $this->authorize('sales.view');
        $q = SalesOrder::with('customer')->when($request->search, fn ($qq) => $qq->where('document_number', 'like', "%{$request->search}%"));
        return Inertia::render('Sales/Orders', ['orders' => $this->paginateProps($q->latest()), 'customers' => Customer::where('is_active', true)->get(), 'items' => Item::where('is_active', true)->orderBy('name')->get(), 'salespeople' => Salesperson::where('is_active', true)->get(), 'warehouses' => Warehouse::where('is_active', true)->get(), 'units' => \App\Models\Unit::where('is_active', true)->orderBy('name')->get(), 'filters' => $request->only('search')]);
    }
    public function show(Request $request, SalesOrder $salesOrder)
    {
        $this->authorize('sales.view');
        $salesOrder->load(['customer','items.item','salespeople.salesperson']);
        return Inertia::render('Sales/OrderDetail', ['order' => $salesOrder, 'canUpdate' => $request->user()->can('sales.update')]);
    }
    public function store(Request $request)
    {
        $this->authorize('sales.create');
        $data = $request->validate([
            'transaction_date' => 'required|date',
            'valid_until' => 'nullable|date',
            'customer_id' => 'required|exists:customers,id',
            'warehouse_id' => 'nullable|exists:warehouses,id',
            'note' => 'nullable|string',
            'salesperson_ids' => 'nullable|array|max:4',
            'salesperson_ids.*' => 'exists:salespeople,id|distinct',
            'items' => 'required|array|min:1',
            'items.*.item_id' => 'required|exists:items,id',
            'items.*.unit_id' => 'nullable|exists:units,id',
            'items.*.qty_unit' => 'required|numeric|gt:0',
            'items.*.unit_price' => 'required|numeric|min:0',
            'items.*.discount_percent' => 'nullable|numeric|min:0|max:100',
        ]);
        DB::transaction(function () use ($data, $request) {
            $customer = Customer::findOrFail($data['customer_id']);
            $order = SalesOrder::create([
                'document_number' => $this->numbers->next('SO', 'SO-', 6),
                'transaction_date' => $data['transaction_date'],
                'valid_until' => $data['valid_until'] ?? null,
                'customer_id' => $customer->id, 'customer_code' => $customer->code, 'customer_name' => $customer->name,
                'warehouse_id' => $data['warehouse_id'] ?? null,
                'status' => 'open', 'posted_at' => now(), 'note' => $data['note'] ?? null,
                'created_by' => $request->user()->id,
            ]);
            $subtotal = '0.00'; $discount = '0.00';
            foreach ($data['items'] as $row) {
                $item = Item::findOrFail($row['item_id']);
                $unitId = !empty($row['unit_id']) ? (int) $row['unit_id'] : (int) ($item->base_unit_id ?? 0);
                $factor = $item->conversionFactorToBase($unitId);
                $qtyBase = bcmul((string) $row['qty_unit'], $factor, 4);
                $lineGross = bcmul((string) $row['qty_unit'], (string) $row['unit_price'], 2);
                $disc = Money::applyPercent($lineGross, (string) ($row['discount_percent'] ?? 0));
                $lineTotal = bcsub($lineGross, $disc, 2);
                SalesOrderItem::create([
                    'sales_order_id' => $order->id, 'item_id' => $item->id, 'item_code' => $item->code, 'item_name' => $item->name,
                    'unit_id' => $unitId ?: null,
                    'qty_unit' => $row['qty_unit'], 'qty_base' => $qtyBase, 'conversion_factor' => $factor,
                    'unit_price' => $row['unit_price'], 'discount_percent' => $row['discount_percent'] ?? 0, 'line_total' => $lineTotal,
                ]);
                $subtotal = bcadd($subtotal, $lineGross, 2);
                $discount = bcadd($discount, $disc, 2);
            }
            $order->update(['subtotal' => $subtotal, 'discount_amount' => $discount, 'grand_total' => bcsub($subtotal, $discount, 2)]);
            $spIds = $data['salesperson_ids'] ?? [];
            $preserveSlots = $spIds !== [] && !array_is_list($spIds);
            foreach ($spIds as $i => $sid) {
                $slot = $preserveSlots ? (int) $i : (int) $i + 1;
                if ($slot < 1 || $slot > 4) {
                    throw \Illuminate\Validation\ValidationException::withMessages(['salesperson_ids' => 'Slot salesperson harus bernilai 1 sampai 4.']);
                }
                SalesOrderSalesperson::create(['sales_order_id' => $order->id, 'salesperson_id' => $sid, 'slot' => $slot]);
            }
        });
        return $this->backWith('Sales Order dibuat. SO tidak mengurangi stok (quotation).');
    }
    public function destroy(SalesOrder $salesOrder)
    {
        $this->authorize('sales.update');
        throw \Illuminate\Validation\ValidationException::withMessages(['status' => 'Sales Order tidak dapat dihapus permanen. Gunakan pembatalan (cancel) dengan status open.']);
    }

    public function cancel(SalesOrder $salesOrder)
    {
        $this->authorize('sales.update');
        DB::transaction(function () use ($salesOrder) {
            $so = SalesOrder::whereKey($salesOrder->id)->lockForUpdate()->firstOrFail();
            if ($so->status !== 'open') {
                throw \Illuminate\Validation\ValidationException::withMessages(['status' => 'Hanya Sales Order berstatus open yang dapat dibatalkan.']);
            }
            if (\App\Models\SalesInvoice::where('sales_order_id', $so->id)->where('status', 'posted')->exists()) {
                throw \Illuminate\Validation\ValidationException::withMessages(['status' => 'Sales Order sudah memiliki invoice diposting.']);
            }
            if (\App\Models\SalesOrderPayment::where('sales_order_id', $so->id)->where('status', 'posted')->exists()) {
                throw \Illuminate\Validation\ValidationException::withMessages(['status' => 'Sales Order sudah memiliki pembayaran DP.']);
            }
            $so->update(['status' => 'cancelled']);
        });
        return $this->backWith('Sales Order dibatalkan.');
    }
    public function printQuotation(SalesOrder $salesOrder)
    {
        $this->authorize('sales.view');
        $salesOrder->load(['customer','items']);
        $pdf = \Barryvdh\DomPDF\Facade\Pdf::loadView('sales.quotation', ['order' => $salesOrder]);
        return $pdf->download('quotation-' . $salesOrder->document_number . '.pdf');
    }
}
