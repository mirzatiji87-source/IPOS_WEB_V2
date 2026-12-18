<?php
namespace App\Http\Controllers\Inventory;

use App\Http\Controllers\Controller;
use App\Models\Item;
use App\Models\SerialNumber;
use App\Models\StockIn;
use App\Models\StockInItem;
use App\Models\StockMovement;
use App\Models\StockOpname;
use App\Models\StockOut;
use App\Models\StockOutItem;
use App\Models\Unit;
use App\Models\Warehouse;
use App\Models\WarehouseTransfer;
use App\Models\WarehouseTransferItem;
use App\Services\AccountingIntegrationService;
use App\Services\DocumentNumberService;
use App\Services\StockService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;

class StockController extends Controller
{
    public function __construct(private StockService $stock, private DocumentNumberService $numbers, private AccountingIntegrationService $acct) {}

    public function balance(Request $request)
    {
        $this->authorize('inventory.view');
        $q = Item::with('baseUnit')->where('type', 'INV')->when($request->search, fn ($qq) => $qq->where(fn ($w) => $w->where('code', 'like', "%{$request->search}%")->orWhere('name', 'like', "%{$request->search}%")));
        $items = $q->paginate(20)->withQueryString();
        $data = collect($items->items())->map(function ($item) use ($request) {
            $wh = $request->warehouse_id ? (int) $request->warehouse_id : null;
            $bal = $this->stock->balance($item->id, $wh);
            return [
                'id' => $item->id, 'code' => $item->code, 'name' => $item->name, 'base_unit' => $item->baseUnit?->name,
                'balance' => $bal, 'min_stock' => (string) $item->min_stock,
                'below_min' => bccomp($bal, (string) $item->min_stock, 4) <= 0 && bccomp((string) $item->min_stock, '0', 4) > 0,
            ];
        });
        return Inertia::render('Inventory/Balances', [
            'items' => ['data' => $data, 'meta' => ['current_page' => $items->currentPage(), 'last_page' => $items->lastPage(), 'total' => $items->total(), 'per_page' => $items->perPage()]],
            'warehouses' => Warehouse::where('is_active', true)->get(),
            'filters' => $request->only('search','warehouse_id'),
        ]);
    }

    public function stockCard(Request $request)
    {
        $this->authorize('inventory.view');
        $itemId = (int) $request->query('item_id');
        $item = $itemId
            ? Item::find($itemId)
            : Item::where('is_active', true)->orderBy('name')->first();
        if ($itemId && !$item) {
            abort(404);
        }
        $from = $request->query('from', now()->startOfMonth()->toDateString());
        $to = $request->query('to', now()->toDateString());
        $wh = $request->query('warehouse_id') ? (int) $request->query('warehouse_id') : null;
        $card = $item
            ? $this->stock->stockCard($item->id, $wh, $from, $to)
            : ['opening' => '0.0000', 'rows' => []];
        return Inertia::render('Inventory/StockCard', ['item' => $item, 'card' => $card, 'filters' => ['from' => $from, 'to' => $to, 'warehouse_id' => $wh], 'items' => Item::where('is_active', true)->orderBy('name')->get(['id','code','name']), 'warehouses' => Warehouse::where('is_active', true)->get()]);
    }

    // ---- Stock In ----
    public function stockIns(Request $request)
    {
        $this->authorize('inventory.view');
        $q = StockIn::with('warehouse')->latest();
        return Inertia::render('Inventory/StockIns', ['stockIns' => $this->paginateProps($q), 'warehouses' => Warehouse::where('is_active', true)->get(), 'items' => Item::where('is_active', true)->orderBy('name')->get(), 'units' => Unit::where('is_active', true)->orderBy('name')->get()]);
    }
    public function storeStockIn(Request $request)
    {
        $this->authorize('inventory.create');
        $data = $request->validate([
            'transaction_date' => 'required|date',
            'warehouse_id' => 'nullable|exists:warehouses,id',
            'note' => 'nullable|string',
            'items' => 'required|array|min:1',
            'items.*.item_id' => 'required|exists:items,id',
            'items.*.unit_id' => 'nullable|exists:units,id',
            'items.*.qty_unit' => 'required|numeric|gt:0',
            'items.*.unit_cost' => 'required|numeric|min:0',
            'items.*.serial_numbers' => 'nullable|string',
        ]);
        $doc = DB::transaction(function () use ($data, $request) {
            $doc = StockIn::create([
                'document_number' => $this->numbers->next('SIN', 'SI-', 6),
                'transaction_date' => $data['transaction_date'],
                'warehouse_id' => $data['warehouse_id'] ?? null,
                'status' => 'posted',
                'posted_at' => now(),
                'posted_by' => $request->user()->id,
                'note' => $data['note'] ?? null,
                'created_by' => $request->user()->id,
            ]);
            $totalCost = '0.00';
            foreach ($data['items'] as $row) {
                $item = Item::findOrFail($row['item_id']);
                $unitId = !empty($row['unit_id']) ? (int) $row['unit_id'] : (int) ($item->base_unit_id ?? 0);
                $factor = $item->conversionFactorToBase($unitId);
                $qtyBase = bcmul((string) $row['qty_unit'], $factor, 4);
                $costPerBase = bccomp($factor, '0', 6) !== 0 ? bcdiv((string) $row['unit_cost'], $factor, 4) : (string) $row['unit_cost'];
                // unit_cost input is per transacted unit; per-base = /factor
                $inItem = StockInItem::create([
                    'stock_in_id' => $doc->id, 'item_id' => $item->id, 'unit_id' => $unitId ?: null,
                    'qty_unit' => $row['qty_unit'], 'qty_base' => $qtyBase, 'conversion_factor' => $factor,
                    'unit_cost' => $row['unit_cost'], 'serial_numbers' => $row['serial_numbers'] ?? null,
                ]);
                $serials = !empty($row['serial_numbers']) ? array_map('trim', explode(',', $row['serial_numbers'])) : null;
                $mv = $this->stock->stockIn($item, $data['warehouse_id'] ?? null, $qtyBase, $costPerBase, 'StockIn', $doc->id, $data['transaction_date'] . ' 00:00:00', 'stockin:' . $doc->id . ':line:' . $inItem->id, $serials, $request->user()->id, ['qty_unit' => (string) $row['qty_unit'], 'conversion_factor' => (string) $factor]);
                $totalCost = bcadd($totalCost, (string) $mv->total_cost, 2);
            }
            $this->acct->stockAdjustment('StockIn', $doc->id, $data['transaction_date'], $totalCost, true);
            return $doc;
        });
        return $this->backWith('Stock In ' . $doc->document_number . ' diposting.');
    }

    // ---- Stock Out ----
    public function stockOuts(Request $request)
    {
        $this->authorize('inventory.view');
        return Inertia::render('Inventory/StockOuts', ['stockOuts' => $this->paginateProps(StockOut::with('warehouse')->latest()), 'warehouses' => Warehouse::where('is_active', true)->get(), 'items' => Item::where('is_active', true)->orderBy('name')->get(), 'units' => Unit::where('is_active', true)->orderBy('name')->get()]);
    }
    public function storeStockOut(Request $request)
    {
        $this->authorize('inventory.create');
        $data = $request->validate([
            'transaction_date' => 'required|date',
            'warehouse_id' => 'nullable|exists:warehouses,id',
            'reason' => 'nullable|string',
            'items' => 'required|array|min:1',
            'items.*.item_id' => 'required|exists:items,id',
            'items.*.unit_id' => 'nullable|exists:units,id',
            'items.*.qty_unit' => 'required|numeric|gt:0',
            'items.*.serial_numbers' => 'nullable|string',
        ]);
        $doc = DB::transaction(function () use ($data, $request) {
            $doc = StockOut::create([
                'document_number' => $this->numbers->next('SOUT', 'SOU-', 6),
                'transaction_date' => $data['transaction_date'],
                'warehouse_id' => $data['warehouse_id'] ?? null,
                'status' => 'posted', 'posted_at' => now(), 'posted_by' => $request->user()->id,
                'reason' => $data['reason'] ?? null,
                'created_by' => $request->user()->id,
            ]);
            $totalCost = '0.00';
            foreach ($data['items'] as $row) {
                $item = Item::findOrFail($row['item_id']);
                $unitId = !empty($row['unit_id']) ? (int) $row['unit_id'] : (int) ($item->base_unit_id ?? 0);
                $factor = $item->conversionFactorToBase($unitId);
                $qtyBase = bcmul((string) $row['qty_unit'], $factor, 4);
                $outItem = StockOutItem::create([
                    'stock_out_id' => $doc->id, 'item_id' => $item->id, 'unit_id' => $unitId ?: null,
                    'qty_unit' => $row['qty_unit'], 'qty_base' => $qtyBase, 'conversion_factor' => $factor,
                    'serial_numbers' => $row['serial_numbers'] ?? null,
                ]);
                $serials = !empty($row['serial_numbers']) ? array_map('trim', explode(',', $row['serial_numbers'])) : null;
                [, $cogs] = $this->stock->stockOut($item, $data['warehouse_id'] ?? null, $qtyBase, 'StockOut', $doc->id, $data['transaction_date'] . ' 00:00:00', 'stockout:' . $doc->id . ':line:' . $outItem->id, $serials, $request->user()->id, ['qty_unit' => (string) $row['qty_unit'], 'conversion_factor' => (string) $factor]);
                $totalCost = bcadd($totalCost, $cogs, 2);
            }
            $this->acct->stockAdjustment('StockOut', $doc->id, $data['transaction_date'], $totalCost, false);
            return $doc;
        });
        return $this->backWith('Stock Out ' . $doc->document_number . ' diposting.');
    }

    // ---- Transfer ----
    public function transfers(Request $request)
    {
        $this->authorize('inventory.view');
        return Inertia::render('Inventory/Transfers', ['transfers' => $this->paginateProps(WarehouseTransfer::with(['fromWarehouse','toWarehouse'])->latest()), 'warehouses' => Warehouse::where('is_active', true)->get(), 'items' => Item::where('is_active', true)->orderBy('name')->get(), 'units' => Unit::where('is_active', true)->orderBy('name')->get()]);
    }
    public function storeTransfer(Request $request)
    {
        $this->authorize('inventory.create');
        $data = $request->validate([
            'transaction_date' => 'required|date',
            'from_warehouse_id' => 'required|exists:warehouses,id',
            'to_warehouse_id' => 'required|exists:warehouses,id|different:from_warehouse_id',
            'note' => 'nullable|string',
            'items' => 'required|array|min:1',
            'items.*.item_id' => 'required|exists:items,id',
            'items.*.unit_id' => 'nullable|exists:units,id',
            'items.*.qty_unit' => 'required|numeric|gt:0',
            'items.*.serial_numbers' => 'nullable|string',
        ]);
        $doc = DB::transaction(function () use ($data, $request) {
            $doc = WarehouseTransfer::create([
                'document_number' => $this->numbers->next('TRF', 'TRF-', 6),
                'transaction_date' => $data['transaction_date'],
                'from_warehouse_id' => $data['from_warehouse_id'],
                'to_warehouse_id' => $data['to_warehouse_id'],
                'status' => 'posted', 'posted_at' => now(), 'posted_by' => $request->user()->id,
                'note' => $data['note'] ?? null,
                'created_by' => $request->user()->id,
            ]);
            foreach ($data['items'] as $row) {
                $item = Item::findOrFail($row['item_id']);
                $unitId = !empty($row['unit_id']) ? (int) $row['unit_id'] : (int) ($item->base_unit_id ?? 0);
                $factor = $item->conversionFactorToBase($unitId);
                $qtyBase = bcmul((string) $row['qty_unit'], $factor, 4);
                $trItem = WarehouseTransferItem::create([
                    'warehouse_transfer_id' => $doc->id, 'item_id' => $item->id, 'unit_id' => $unitId ?: null,
                    'qty_unit' => $row['qty_unit'], 'qty_base' => $qtyBase, 'conversion_factor' => $factor,
                    'serial_numbers' => $row['serial_numbers'] ?? null,
                ]);
                // Out from source (FIFO), in to dest at same avg cost with per-line idempotency.
                $serials = !empty($row['serial_numbers']) ? array_map('trim', explode(',', $row['serial_numbers'])) : null;
                $outOpts = [
                    'qty_unit' => (string) $row['qty_unit'],
                    'conversion_factor' => (string) $factor,
                    'serial_status' => 'in_stock',
                    'serial_to_warehouse_id' => (int) $data['to_warehouse_id'],
                ];
                [, $cogs] = $this->stock->stockOut($item, (int) $data['from_warehouse_id'], $qtyBase, 'WarehouseTransferOut', $doc->id, $data['transaction_date'] . ' 00:00:00', 'transfer:' . $doc->id . ':out:' . $trItem->id, $serials, $request->user()->id, $outOpts);
                $unitCost = bccomp($qtyBase, '0', 4) > 0 ? bcdiv($cogs, $qtyBase, 4) : '0';
                $inOpts = ['qty_unit' => (string) $row['qty_unit'], 'conversion_factor' => (string) $factor, 'skip_serial_check' => true];
                $this->stock->stockIn($item, (int) $data['to_warehouse_id'], $qtyBase, $unitCost, 'WarehouseTransferIn', $doc->id, $data['transaction_date'] . ' 00:00:00', 'transfer:' . $doc->id . ':in:' . $trItem->id, null, $request->user()->id, $inOpts);
            }
            return $doc;
        });
        return $this->backWith('Transfer ' . $doc->document_number . ' diposting. Total stok perusahaan tidak berubah.');
    }

    // ---- Opname ----
    public function opnames(Request $request)
    {
        $this->authorize('inventory.view');
        return Inertia::render('Inventory/Opnames', ['opnames' => $this->paginateProps(StockOpname::with('warehouse')->latest()), 'warehouses' => Warehouse::where('is_active', true)->get(), 'items' => Item::where('is_active', true)->orderBy('name')->get()]);
    }
    public function storeOpname(Request $request)
    {
        $this->authorize('inventory.create');
        $data = $request->validate([
            'transaction_date' => 'required|date',
            'warehouse_id' => 'nullable|exists:warehouses,id',
            'note' => 'nullable|string',
            'items' => 'required|array|min:1',
            'items.*.item_id' => 'required|exists:items,id',
            'items.*.physical_qty' => 'required|numeric|min:0',
            'items.*.reason' => 'nullable|string',
        ]);
        $doc = DB::transaction(function () use ($data, $request) {
            $doc = StockOpname::create([
                'document_number' => $this->numbers->next('OPN', 'OPN-', 6),
                'transaction_date' => $data['transaction_date'],
                'warehouse_id' => $data['warehouse_id'] ?? null,
                'status' => 'posted', 'posted_at' => now(), 'posted_by' => $request->user()->id, 'approved_by' => $request->user()->id,
                'note' => $data['note'] ?? null,
                'created_by' => $request->user()->id,
            ]);
            $incTotal = '0.00';
            $decTotal = '0.00';
            foreach ($data['items'] as $row) {
                $item = Item::findOrFail($row['item_id']);
                if (!$item->managesStock()) {
                    throw ValidationException::withMessages(['items' => "Item non-inventory {$item->code} tidak dapat diopname."]);
                }
                $system = $this->stock->balance($item->id, $data['warehouse_id'] ?? null);
                $diff = bcsub((string) $row['physical_qty'], $system, 4);
                $opnameItem = $doc->items()->create([
                    'item_id' => $item->id, 'system_qty' => $system, 'physical_qty' => $row['physical_qty'],
                    'difference_qty' => $diff, 'reason' => $row['reason'] ?? null,
                ]);
                if (bccomp($diff, '0', 4) > 0) {
                    $unitCost = (string) ($item->cost_price ?? 0);
                    $layer = \App\Models\CostLayer::where('item_id', $item->id)->where('warehouse_id', $data['warehouse_id'] ?? null)->where('qty_remaining', '>', 0)->orderByDesc('id')->first();
                    if ($layer) $unitCost = (string) $layer->unit_cost;
                    $mv = $this->stock->stockIn($item, $data['warehouse_id'] ?? null, $diff, $unitCost, 'StockOpname', $doc->id, $data['transaction_date'] . ' 00:00:00', 'opname-in:' . $doc->id . ':line:' . $opnameItem->id, null, $request->user()->id);
                    $incTotal = bcadd($incTotal, (string) $mv->total_cost, 2);
                } elseif (bccomp($diff, '0', 4) < 0) {
                    $qtyOut = bcmul($diff, '-1', 4);
                    [, $cogs] = $this->stock->stockOut($item, $data['warehouse_id'] ?? null, $qtyOut, 'StockOpname', $doc->id, $data['transaction_date'] . ' 00:00:00', 'opname-out:' . $doc->id . ':line:' . $opnameItem->id, null, $request->user()->id);
                    $decTotal = bcadd($decTotal, $cogs, 2);
                }
            }
            $this->acct->stockAdjustment('StockOpname:in', $doc->id, $data['transaction_date'], $incTotal, true, $request->user()->id);
            $this->acct->stockAdjustment('StockOpname:out', $doc->id, $data['transaction_date'], $decTotal, false, $request->user()->id);
            return $doc;
        });
        return $this->backWith('Opname ' . $doc->document_number . ' diposting.');
    }

    public function serials(Request $request)
    {
        $this->authorize('inventory.view');
        $q = SerialNumber::with('item:id,code,name', 'warehouse:id,name')->when($request->search, fn ($qq) => $qq->where('serial_number', 'like', "%{$request->search}%"))
            ->when($request->status, fn ($qq) => $qq->where('status', $request->status));
        return Inertia::render('Inventory/Serials', ['serials' => $this->paginateProps($q->latest()), 'filters' => $request->only('search','status')]);
    }

    public function movements(Request $request)
    {
        $this->authorize('inventory.view');
        $q = StockMovement::with('item:id,code,name')->when($request->item_id, fn ($qq) => $qq->where('item_id', $request->item_id))
            ->when($request->from, fn ($qq) => $qq->whereDate('movement_date', '>=', $request->from))
            ->when($request->to, fn ($qq) => $qq->whereDate('movement_date', '<=', $request->to));
        return Inertia::render('Inventory/Movements', ['movements' => $this->paginateProps($q->latest('movement_date')), 'items' => Item::where('is_active', true)->orderBy('name')->get(['id','code','name']), 'filters' => $request->only('item_id','from','to')]);
    }
}
