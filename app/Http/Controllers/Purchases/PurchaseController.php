<?php
namespace App\Http\Controllers\Purchases;

use App\Http\Controllers\Controller;
use App\Models\Item;
use App\Models\Purchase;
use App\Models\PurchaseItem;
use App\Models\PurchaseOrder;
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

class PurchaseController extends Controller
{
    public function __construct(private DocumentNumberService $numbers, private StockService $stock, private PurchaseService $purchaseSvc, private AccountingIntegrationService $acct) {}

    public function index(Request $request)
    {
        $this->authorize('purchases.view');
        $q = Purchase::with('supplier')->when($request->search, fn ($qq) => $qq->where('document_number', 'like', "%{$request->search}%"));
        return Inertia::render('Purchases/Purchases', ['purchases' => $this->paginateProps($q->latest()), 'suppliers' => Supplier::where('is_active', true)->get(), 'items' => Item::where('is_active', true)->orderBy('name')->get(), 'warehouses' => Warehouse::where('is_active', true)->get(), 'units' => \App\Models\Unit::where('is_active', true)->orderBy('name')->get(), 'orders' => PurchaseOrder::with('items.item')->whereIn('status', ['open','partially_received'])->latest()->get(), 'filters' => $request->only('search')]);
    }
    public function show(Purchase $purchase)
    {
        $this->authorize('purchases.view');
        $purchase->load(['supplier','items.item','items.unit']);
        return Inertia::render('Purchases/PurchaseDetail', ['purchase' => $purchase]);
    }
    public function store(Request $request)
    {
        $this->authorize('purchases.create');
        $data = $request->validate([
            'transaction_date' => 'required|date',
            'due_date' => 'nullable|date',
            'supplier_id' => 'required|exists:suppliers,id',
            'purchase_order_id' => 'nullable|exists:purchase_orders,id',
            'warehouse_id' => 'nullable|exists:warehouses,id',
            'invoice_number' => 'nullable|string|max:100',
            'tax_code' => 'nullable|string|max:50',
            'note' => 'nullable|string',
            'items' => 'required|array|min:1',
            'items.*.item_id' => 'required|exists:items,id',
            'items.*.purchase_order_item_id' => 'nullable|exists:purchase_order_items,id',
            'items.*.unit_id' => 'nullable|exists:units,id',
            'items.*.warehouse_id' => 'nullable|exists:warehouses,id',
            'items.*.qty_unit' => 'required|numeric|gt:0',
            'items.*.unit_price' => 'required|numeric|min:0',
            'items.*.discount_percent' => 'nullable|numeric|min:0|max:100',
            'items.*.serial_numbers' => 'nullable|string',
        ]);
        $purchase = DB::transaction(function () use ($data, $request) {
            $po = null;
            if (!empty($data['purchase_order_id'])) {
                $po = PurchaseOrder::whereKey($data['purchase_order_id'])->lockForUpdate()->firstOrFail();
            }
            if (!$po) {
                foreach ($data['items'] as $it) {
                    if (!empty($it['purchase_order_item_id'])) {
                        $prePoi = \App\Models\PurchaseOrderItem::find($it['purchase_order_item_id']);
                        if ($prePoi) {
                            $po = PurchaseOrder::whereKey($prePoi->purchase_order_id)->lockForUpdate()->firstOrFail();
                        }
                        break;
                    }
                }
            }
            $supplier = Supplier::whereKey($data['supplier_id'])->lockForUpdate()->firstOrFail();
            if ($po) {
                if ((int) $po->supplier_id !== (int) $supplier->id) {
                    throw ValidationException::withMessages(['purchase_order_id' => 'PO bukan milik supplier ini.']);
                }
                if (!in_array($po->status, ['open', 'partially_received'], true)) {
                    throw ValidationException::withMessages(['purchase_order_id' => 'PO sudah dibatalkan/ditutup/dipenuhi.']);
                }
            }
            $purchase = Purchase::create([
                'document_number' => $this->numbers->next('PUR', 'PUR-', 6),
                'transaction_date' => $data['transaction_date'],
                'due_date' => $data['due_date'] ?? null,
                'supplier_id' => $supplier->id, 'supplier_code' => $supplier->code, 'supplier_name' => $supplier->name,
                'purchase_order_id' => $po?->id,
                'warehouse_id' => $data['warehouse_id'] ?? null,
                'invoice_number' => $data['invoice_number'] ?? null,
                'status' => 'posted', 'posted_at' => now(),
                'tax_code' => $data['tax_code'] ?? null,
                'note' => $data['note'] ?? null,
                'created_by' => $request->user()->id,
            ]);
            $subtotal = '0.00'; $discountTotal = '0.00'; $taxTotal = '0.00'; $grand = '0.00';
            $taxRate = $purchase->tax_code ? \App\Models\Tax::rateFor($purchase->tax_code, $data['transaction_date']) : 0;

            foreach ($data['items'] as $row) {
                $item = Item::findOrFail($row['item_id']);
                $unitId = !empty($row['unit_id']) ? (int) $row['unit_id'] : (int) ($item->base_unit_id ?? 0);
                $factor = $item->conversionFactorToBase($unitId);
                $qtyBase = bcmul((string) $row['qty_unit'], $factor, 4);
                $whId = $row['warehouse_id'] ?? $data['warehouse_id'] ?? null;

                // PO fulfillment check
                if ($po && empty($row['purchase_order_item_id'])) {
                    throw ValidationException::withMessages(['items' => 'Setiap item pembelian dari PO wajib dipilih dari baris PO.']);
                }
                if (!empty($row['purchase_order_item_id'])) {
                    $poi = \App\Models\PurchaseOrderItem::whereKey($row['purchase_order_item_id'])->lockForUpdate()->firstOrFail();
                    if (!$po || (int) $poi->purchase_order_id !== (int) $po->id) {
                        throw ValidationException::withMessages(['items' => 'Item PO tidak sesuai dengan PO yang dipilih.']);
                    }
                    if ((int) $poi->item_id !== (int) $item->id) {
                        throw ValidationException::withMessages(['items' => 'Item tidak sesuai dengan item PO.']);
                    }
                    $remaining = bcsub((string) $poi->qty_base, (string) $poi->received_qty_base, 4);
                    if (bccomp($remaining, $qtyBase, 4) < 0) {
                        throw ValidationException::withMessages(['items' => 'Qty melebihi sisa PO.']);
                    }
                    $poi->received_qty_base = bcadd((string) $poi->received_qty_base, $qtyBase, 4);
                    $poi->save();
                }

                $lineGross = bcmul((string) $row['qty_unit'], (string) $row['unit_price'], 2);
                $disc = Money::applyPercent($lineGross, (string) ($row['discount_percent'] ?? 0));
                $afterDisc = bcsub($lineGross, $disc, 2);
                $taxAmt = $taxRate > 0 ? Money::applyPercent($afterDisc, (string) $taxRate) : '0.00';
                $lineTotal = bcadd($afterDisc, $taxAmt, 2);
                $unitCostPerBase = bccomp($factor, '0', 6) !== 0 ? bcdiv($afterDisc, $qtyBase, 4) : (string) $row['unit_price'];

                $pi = PurchaseItem::create([
                    'purchase_id' => $purchase->id,
                    'purchase_order_item_id' => $row['purchase_order_item_id'] ?? null,
                    'item_id' => $item->id, 'item_code' => $item->code, 'item_name' => $item->name,
                    'unit_id' => $unitId ?: null, 'warehouse_id' => $whId,
                    'qty_unit' => $row['qty_unit'], 'qty_base' => $qtyBase, 'conversion_factor' => $factor,
                    'unit_price' => $row['unit_price'], 'discount_percent' => $row['discount_percent'] ?? 0,
                    'tax_amount' => $taxAmt, 'line_total' => $lineTotal, 'unit_cost' => $unitCostPerBase,
                    'serial_numbers' => $row['serial_numbers'] ?? null,
                ]);

                if ($item->managesStock()) {
                    $serials = !empty($row['serial_numbers']) ? array_map('trim', explode(',', $row['serial_numbers'])) : null;
                    $this->stock->stockIn($item, $whId ? (int) $whId : null, $qtyBase, $unitCostPerBase, 'Purchase', $purchase->id, $data['transaction_date'] . ' 00:00:00', 'purchase:' . $purchase->id . ':' . $pi->id, $serials, $request->user()->id, ['qty_unit' => (string) $row['qty_unit'], 'conversion_factor' => (string) $factor]);
                }

                $subtotal = bcadd($subtotal, $lineGross, 2);
                $discountTotal = bcadd($discountTotal, $disc, 2);
                $taxTotal = bcadd($taxTotal, $taxAmt, 2);
                $grand = bcadd($grand, $lineTotal, 2);
            }
            $purchase->update([
                'subtotal' => $subtotal, 'discount_amount' => $discountTotal,
                'tax_rate' => $taxRate, 'tax_amount' => $taxTotal, 'grand_total' => $grand,
            ]);

            // Update PO status
            if ($purchase->purchase_order_id) {
                $po = PurchaseOrder::whereKey($purchase->purchase_order_id)->lockForUpdate()->first();
                if ($po) {
                    $allDone = $po->items()->get()->every(fn ($i) => bccomp((string) $i->received_qty_base, (string) $i->qty_base, 4) >= 0);
                    $po->update(['status' => $allDone ? 'fulfilled' : 'partially_received', 'received_amount' => bcadd((string) $po->received_amount, $grand, 2)]);
                }
                $this->purchaseSvc->allocateDp($purchase);
            }

            // Accounting: purchase accrual (AP) then DP settlement from supplier advance
            $purchase->refresh();
            $this->acct->purchasePosted($purchase);
            if ($purchase->purchase_order_id) {
                $this->acct->syncPurchaseSettlementsForPo((int) $purchase->purchase_order_id);
            }
            return $purchase;
        });
        return redirect()->route('purchases.invoices.show', $purchase);
    }

    public function priceHistory(Request $request)
    {
        $this->authorize('purchases.view');
        $q = PurchaseItem::with('purchase.supplier')->when($request->item_id, fn ($qq) => $qq->where('item_id', $request->item_id))
            ->whereHas('purchase', fn ($qq) => $qq->where('status', 'posted'))
            ->orderByDesc('id');
        return Inertia::render('Purchases/PriceHistory', ['history' => $this->paginateProps($q), 'items' => Item::orderBy('name')->get(['id','code','name']), 'filters' => $request->only('item_id')]);
    }
}
