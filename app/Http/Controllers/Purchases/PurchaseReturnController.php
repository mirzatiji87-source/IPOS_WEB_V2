<?php
namespace App\Http\Controllers\Purchases;

use App\Http\Controllers\Controller;
use App\Models\Item;
use App\Models\Purchase;
use App\Models\PurchaseItem;
use App\Models\PurchaseReturn;
use App\Models\Supplier;
use App\Services\AccountingIntegrationService;
use App\Services\DocumentNumberService;
use App\Services\StockService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;

class PurchaseReturnController extends Controller
{
    public function __construct(private DocumentNumberService $numbers, private StockService $stock, private AccountingIntegrationService $acct) {}

    public function index(Request $request)
    {
        $this->authorize('purchases.view');
        $q = PurchaseReturn::with('supplier')->latest();
        return Inertia::render('Purchases/PurchaseReturns', ['returns' => $this->paginateProps($q), 'suppliers' => Supplier::where('is_active', true)->get(), 'purchases' => Purchase::with('items.item')->where('status', 'posted')->latest()->get(), 'items' => Item::where('is_active', true)->orderBy('name')->get(['id','code','name','type'])]);
    }

    public function store(Request $request)
    {
        $this->authorize('purchases.create');
        $data = $request->validate([
            'transaction_date' => 'required|date',
            'supplier_id' => 'required|exists:suppliers,id',
            'purchase_id' => 'nullable|exists:purchases,id',
            'reason' => 'nullable|string',
            'items' => 'required|array|min:1',
            'items.*.purchase_item_id' => 'nullable|exists:purchase_items,id',
            'items.*.item_id' => 'required|exists:items,id',
            'items.*.unit_id' => 'nullable|exists:units,id',
            'items.*.qty_unit' => 'required|numeric|gt:0',
            'items.*.serial_numbers' => 'nullable|string',
        ]);
        $ret = DB::transaction(function () use ($data, $request) {
            $purchase = !empty($data['purchase_id']) ? Purchase::whereKey($data['purchase_id'])->lockForUpdate()->firstOrFail() : null;
            if (!$purchase) {
                foreach ($data['items'] as $it) {
                    if (!empty($it['purchase_item_id'])) {
                        $prePi = PurchaseItem::find($it['purchase_item_id']);
                        if ($prePi) {
                            $purchase = Purchase::whereKey($prePi->purchase_id)->lockForUpdate()->firstOrFail();
                        }
                        break;
                    }
                }
            }
            if ($purchase) {
                if ($purchase->status !== 'posted') {
                    throw ValidationException::withMessages(['purchase_id' => 'Pembelian belum diposting.']);
                }
                if ((int) $purchase->supplier_id !== (int) $data['supplier_id']) {
                    throw ValidationException::withMessages(['supplier_id' => 'Supplier tidak sesuai dengan pembelian.']);
                }
            }
            $ret = PurchaseReturn::create([
                'document_number' => $this->numbers->next('PRET', 'PRET-', 6),
                'transaction_date' => $data['transaction_date'],
                'supplier_id' => $data['supplier_id'],
                'purchase_id' => $purchase?->id,
                'status' => 'posted', 'posted_at' => now(),
                'reason' => $data['reason'] ?? null,
                'created_by' => $request->user()->id,
            ]);
            $grand = '0.00';
            foreach ($data['items'] as $idx => $row) {
                $item = Item::findOrFail($row['item_id']);
                $purchaseItem = null;
                $unitId = !empty($row['unit_id']) ? (int) $row['unit_id'] : (int) ($item->base_unit_id ?? 0);

                if ($purchase && empty($row['purchase_item_id'])) {
                    throw ValidationException::withMessages(['items' => 'Setiap item retur wajib dipilih dari baris pembelian yang dipilih.']);
                }
                if (!empty($row['purchase_item_id'])) {
                    $purchaseItem = PurchaseItem::whereKey($row['purchase_item_id'])->lockForUpdate()->firstOrFail();
                    if ($purchase && (int) $purchaseItem->purchase_id !== (int) $purchase->id) {
                        throw ValidationException::withMessages(['items' => 'Item retur bukan milik pembelian yang dipilih.']);
                    }
                    if ((int) $purchaseItem->item_id !== (int) $item->id) {
                        throw ValidationException::withMessages(['items' => 'Item tidak sesuai dengan item pembelian.']);
                    }
                    if (!$purchase) {
                        $purchase = Purchase::whereKey($purchaseItem->purchase_id)->lockForUpdate()->first();
                        if ($purchase && (int) $purchase->supplier_id !== (int) $data['supplier_id']) {
                            throw ValidationException::withMessages(['supplier_id' => 'Supplier tidak sesuai dengan pembelian item.']);
                        }
                    }
                    if (empty($row['unit_id']) && $purchaseItem->unit_id) $unitId = (int) $purchaseItem->unit_id;
                }
                $factor = $item->conversionFactorToBase($unitId);
                $qtyBase = bcmul((string) $row['qty_unit'], $factor, 4);
                $serials = !empty($row['serial_numbers']) ? array_map('trim', explode(',', (string) $row['serial_numbers'])) : null;

                if ($item->is_serialized) {
                    if (!$purchase || !$purchaseItem) {
                        throw ValidationException::withMessages(['items' => 'Retur item serial wajib terhubung ke dokumen dan baris pembelian asal.']);
                    }
                    if (!$serials) {
                        throw ValidationException::withMessages(['serial' => "Item {$item->code} wajib serial untuk retur."]);
                    }
                    $purchaseLineSerials = !empty($purchaseItem->serial_numbers) ? array_map('trim', explode(',', (string) $purchaseItem->serial_numbers)) : [];
                    foreach ($serials as $sn) {
                        if ($sn === '' || !in_array($sn, $purchaseLineSerials, true)) {
                            throw ValidationException::withMessages(['serial' => "Serial {$sn} bukan bagian dari baris pembelian ini."]);
                        }
                    }
                }

                $taxPortion = '0.0000';
                if ($purchaseItem) {
                    $returnable = bcsub((string) $purchaseItem->qty_base, (string) $purchaseItem->returned_qty_base, 4);
                    if (bccomp($returnable, $qtyBase, 4) < 0) {
                        throw ValidationException::withMessages(['items' => 'Qty retur melebihi yang dapat diretur.']);
                    }
                    $purchaseItem->returned_qty_base = bcadd((string) $purchaseItem->returned_qty_base, $qtyBase, 4);
                    $purchaseItem->save();
                    if (bccomp((string) $purchaseItem->qty_base, '0', 4) > 0 && bccomp((string) $purchaseItem->tax_amount, '0', 2) > 0) {
                        $taxPortion = bcmul((string) $purchaseItem->tax_amount, bcdiv($qtyBase, (string) $purchaseItem->qty_base, 8), 2);
                    }
                }

                $whId = $purchaseItem?->warehouse_id ?? $purchase?->warehouse_id ?? null;

                if ($item->managesStock()) {
                    [$mv, $cogs] = $this->stock->stockOut($item, $whId ? (int) $whId : null, $qtyBase, 'PurchaseReturn', $ret->id, $data['transaction_date'] . ' 00:00:00', 'preturn:' . $ret->id . ':line:' . $idx, $serials, $request->user()->id, ['qty_unit' => (string) $row['qty_unit'], 'conversion_factor' => (string) $factor, 'serial_source_type' => 'Purchase', 'serial_source_id' => $purchase?->id, 'serial_status' => 'returned']);
                    $net = (string) $cogs;
                } else {
                    $fallback = $purchaseItem ? (string) $purchaseItem->unit_cost : (string) ($item->cost_price ?? 0);
                    $net = bcmul($qtyBase, $fallback, 2);
                }
                $unitCostStored = bccomp($qtyBase, '0', 4) > 0 ? bcdiv($net, $qtyBase, 4) : '0.0000';
                $netStored = bcmul($qtyBase, $unitCostStored, 2);
                $lineTotal = bcadd($netStored, bcadd($taxPortion, '0', 2), 2);

                $ret->items()->create([
                    'purchase_item_id' => $row['purchase_item_id'] ?? null,
                    'item_id' => $item->id, 'unit_id' => $unitId ?: null,
                    'qty_unit' => $row['qty_unit'], 'qty_base' => $qtyBase, 'conversion_factor' => $factor,
                    'unit_cost' => $unitCostStored, 'line_total' => $lineTotal,
                    'serial_numbers' => $row['serial_numbers'] ?? null,
                ]);
                $grand = bcadd($grand, $lineTotal, 2);
            }
            $ret->update(['grand_total' => $grand]);
            $ret->load('items');
            $this->acct->purchaseReturnPosted($ret);
            return $ret;
        });
        return $this->backWith('Retur pembelian ' . $ret->document_number . ' diposting.');
    }
}
