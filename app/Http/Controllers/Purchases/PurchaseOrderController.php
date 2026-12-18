<?php
namespace App\Http\Controllers\Purchases;

use App\Http\Controllers\Controller;
use App\Models\Item;
use App\Models\Purchase;
use App\Models\PurchaseItem;
use App\Models\PurchaseOrder;
use App\Models\PurchaseOrderItem;
use App\Models\PurchaseReturn;
use App\Models\Supplier;
use App\Models\SupplierPayment;
use App\Models\Warehouse;
use App\Services\AccountingIntegrationService;
use App\Services\DocumentNumberService;
use App\Services\Money;
use App\Services\PurchaseService;
use App\Services\StockService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;

class PurchaseOrderController extends Controller
{
    public function __construct(private DocumentNumberService $numbers) {}

    public function index(Request $request)
    {
        $this->authorize('purchases.view');
        $q = PurchaseOrder::with('supplier')->when($request->search, fn ($qq) => $qq->where('document_number', 'like', "%{$request->search}%"));
        return Inertia::render('Purchases/Orders', ['orders' => $this->paginateProps($q->latest()), 'suppliers' => Supplier::where('is_active', true)->get(), 'items' => Item::where('is_active', true)->orderBy('name')->get(), 'warehouses' => Warehouse::where('is_active', true)->get(), 'units' => \App\Models\Unit::where('is_active', true)->orderBy('name')->get(), 'filters' => $request->only('search')]);
    }
    public function show(Request $request, PurchaseOrder $purchaseOrder)
    {
        $this->authorize('purchases.view');
        $purchaseOrder->load(['supplier','items.item','items.unit']);
        return Inertia::render('Purchases/OrderDetail', ['order' => $purchaseOrder, 'canUpdate' => $request->user()->can('purchases.update')]);
    }
    public function store(Request $request)
    {
        $this->authorize('purchases.create');
        $data = $request->validate([
            'transaction_date' => 'required|date',
            'expected_date' => 'nullable|date',
            'supplier_id' => 'required|exists:suppliers,id',
            'warehouse_id' => 'nullable|exists:warehouses,id',
            'note' => 'nullable|string',
            'items' => 'required|array|min:1',
            'items.*.item_id' => 'required|exists:items,id',
            'items.*.unit_id' => 'nullable|exists:units,id',
            'items.*.qty_unit' => 'required|numeric|gt:0',
            'items.*.unit_price' => 'required|numeric|min:0',
            'items.*.discount_percent' => 'nullable|numeric|min:0|max:100',
        ]);
        DB::transaction(function () use ($data, $request) {
            $supplier = Supplier::findOrFail($data['supplier_id']);
            $order = PurchaseOrder::create([
                'document_number' => $this->numbers->next('PO', 'PO-', 6),
                'transaction_date' => $data['transaction_date'],
                'expected_date' => $data['expected_date'] ?? null,
                'supplier_id' => $supplier->id, 'supplier_code' => $supplier->code, 'supplier_name' => $supplier->name,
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
                PurchaseOrderItem::create([
                    'purchase_order_id' => $order->id, 'item_id' => $item->id, 'item_code' => $item->code, 'item_name' => $item->name,
                    'unit_id' => $unitId ?: null, 'unit_code' => null,
                    'qty_unit' => $row['qty_unit'], 'qty_base' => $qtyBase, 'conversion_factor' => $factor,
                    'unit_price' => $row['unit_price'], 'discount_percent' => $row['discount_percent'] ?? 0, 'line_total' => $lineTotal,
                ]);
                $subtotal = bcadd($subtotal, $lineGross, 2);
                $discount = bcadd($discount, $disc, 2);
            }
            $order->update(['subtotal' => $subtotal, 'discount_amount' => $discount, 'grand_total' => bcsub($subtotal, $discount, 2)]);
        });
        return $this->backWith('PO dibuat. PO tidak menambah stok.');
    }
    public function destroy(PurchaseOrder $purchaseOrder)
    {
        $this->authorize('purchases.update');
        throw ValidationException::withMessages(['status' => 'PO tidak dapat dihapus permanen. Gunakan pembatalan (cancel) dengan status open.']);
    }

    public function cancel(PurchaseOrder $purchaseOrder)
    {
        $this->authorize('purchases.update');
        DB::transaction(function () use ($purchaseOrder) {
            $po = PurchaseOrder::whereKey($purchaseOrder->id)->lockForUpdate()->firstOrFail();
            if ($po->status !== 'open') {
                throw ValidationException::withMessages(['status' => 'Hanya PO berstatus open yang dapat dibatalkan.']);
            }
            if (Purchase::where('purchase_order_id', $po->id)->where('status', 'posted')->exists()) {
                throw ValidationException::withMessages(['status' => 'PO sudah memiliki pembelian diposting.']);
            }
            if (SupplierPayment::where('purchase_order_id', $po->id)->where('status', 'posted')->exists()) {
                throw ValidationException::withMessages(['status' => 'PO sudah memiliki pembayaran DP.']);
            }
            $po->update(['status' => 'cancelled']);
        });
        return $this->backWith('PO dibatalkan.');
    }
}
