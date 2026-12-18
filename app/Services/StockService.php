<?php
namespace App\Services;

use App\Models\CostLayer;
use App\Models\CostLayerAllocation;
use App\Models\Item;
use App\Models\SerialMovement;
use App\Models\SerialNumber;
use App\Models\StockMovement;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use RuntimeException;

/**
 * FIFO stock ledger. Source of truth = stock_movements.
 * Global lock order: items (by id) -> warehouses -> cost_layers.
 * Default: no negative inventory for INV items.
 */
class StockService
{
    public function balance(int $itemId, ?int $warehouseId = null): string
    {
        $q = StockMovement::where('item_id', $itemId);
        if ($warehouseId) $q->where('warehouse_id', $warehouseId);
        $bal = $q->sum('qty_base') ?: 0;
        return bcadd((string) $bal, '0.0000', 4);
    }

    public function inventoryValue(?int $warehouseId = null): string
    {
        $q = CostLayer::where('is_active', true)->where('qty_remaining', '>', 0);
        if ($warehouseId) $q->where('warehouse_id', $warehouseId);
        $total = '0.00';
        foreach ($q->get() as $layer) {
            $total = bcadd($total, bcmul((string) $layer->qty_remaining, (string) $layer->unit_cost, 2), 2);
        }
        return $total;
    }

    /**
     * Add stock: creates cost layer + positive movement.
     * @return StockMovement
     */
    public function stockIn(Item $item, ?int $warehouseId, string $qtyBase, string $unitCost, string $sourceType, int $sourceId, $movementDate, ?string $idempotencyKey = null, ?array $serials = null, ?int $userId = null, array $opts = []): StockMovement
    {
        if (!$item->managesStock()) {
            throw ValidationException::withMessages(['item' => "Item non-inventory tidak boleh menambah stok fisik."]);
        }
        if (bccomp($qtyBase, '0', 4) <= 0) {
            throw ValidationException::withMessages(['qty' => 'Qty harus > 0.']);
        }

        return DB::transaction(function () use ($item, $warehouseId, $qtyBase, $unitCost, $sourceType, $sourceId, $movementDate, $idempotencyKey, $serials, $userId, $opts) {
            // Lock item row first (global order)
            Item::whereKey($item->id)->lockForUpdate()->first();
            if ($idempotencyKey) {
                $existing = StockMovement::where('idempotency_key', $idempotencyKey)->lockForUpdate()->first();
                if ($existing) return $existing;
            }

            $skipSerialCheck = (bool) ($opts['skip_serial_check'] ?? false);
            if (!$item->is_serialized && $serials) {
                throw ValidationException::withMessages(['serial' => "Item {$item->code} bukan item berserial."]);
            }
            if ($item->is_serialized && !$skipSerialCheck) {
                if (!$serials || count($serials) === 0) {
                    throw ValidationException::withMessages(['serial' => "Item {$item->code} wajib serial."]);
                }
                $serials = $this->normalizeSerials($serials);
                $this->assertSerialQuantity($item, $qtyBase, $serials);
            }

            $layer = CostLayer::create([
                'item_id' => $item->id,
                'warehouse_id' => $warehouseId,
                'source_type' => $sourceType,
                'source_id' => $sourceId,
                'layer_date' => $movementDate,
                'qty_original' => $qtyBase,
                'qty_remaining' => $qtyBase,
                'unit_cost' => $unitCost,
                'total_cost_original' => bcmul($qtyBase, $unitCost, 2),
                'is_active' => true,
            ]);

            $totalCost = bcmul($qtyBase, $unitCost, 2);
            $movement = StockMovement::create([
                'item_id' => $item->id,
                'warehouse_id' => $warehouseId,
                'qty_base' => $qtyBase,
                'qty_unit' => (string) ($opts['qty_unit'] ?? $qtyBase),
                'conversion_factor' => (string) ($opts['conversion_factor'] ?? '1'),
                'unit_cost' => $unitCost,
                'total_cost' => $totalCost,
                'source_type' => $sourceType,
                'source_id' => $sourceId,
                'cost_layer_id' => $layer->id,
                'movement_date' => $movementDate,
                'user_id' => $userId,
                'idempotency_key' => $idempotencyKey,
            ]);

            CostLayerAllocation::create([
                'stock_movement_id' => $movement->id,
                'cost_layer_id' => $layer->id,
                'qty' => $qtyBase,
                'unit_cost' => $unitCost,
                'total_cost' => $totalCost,
            ]);

            if ($serials && !$skipSerialCheck) {
                $this->registerSerials($item, $warehouseId, $serials, $sourceType, $sourceId, $movementDate);
            }

            return $movement;
        });
    }

    private function normalizeSerials(array $serials): array
    {
        $normalized = [];
        $seen = [];
        foreach ($serials as $sn) {
            $value = trim((string) $sn);
            if ($value === '') {
                throw ValidationException::withMessages(['serial' => 'Serial tidak boleh kosong.']);
            }
            $key = strtolower($value);
            if (isset($seen[$key])) {
                throw ValidationException::withMessages(['serial' => "Serial duplikat: {$value}."]);
            }
            $seen[$key] = true;
            $normalized[] = $value;
        }
        if (count($normalized) === 0) {
            throw ValidationException::withMessages(['serial' => 'Serial wajib diisi.']);
        }
        return $normalized;
    }

    private function assertSerialQuantity(Item $item, string $qtyBase, array $serials): void
    {
        if (bccomp((string) count($serials), $qtyBase, 4) !== 0) {
            throw ValidationException::withMessages([
                'serial' => "Jumlah serial (" . count($serials) . ") harus sama dengan qty base ({$qtyBase}) untuk item {$item->code}.",
            ]);
        }
    }

    private function registerSerials(Item $item, ?int $warehouseId, array $serials, string $sourceType, int $sourceId, $movementDate): void
    {
        foreach ($serials as $sn) {
            $sn = trim((string) $sn);
            if ($sn === '') continue;
            $existing = SerialNumber::where('item_id', $item->id)->where('serial_number', $sn)->first();
            if ($existing) {
                throw ValidationException::withMessages(['serial' => "Serial {$sn} sudah terdaftar."]);
            }
            $record = SerialNumber::create([
                'item_id' => $item->id,
                'warehouse_id' => $warehouseId,
                'serial_number' => $sn,
                'status' => 'in_stock',
                'source_type' => $sourceType,
                'source_id' => $sourceId,
            ]);
            SerialMovement::create([
                'serial_number_id' => $record->id,
                'from_status' => null,
                'to_status' => 'in_stock',
                'from_warehouse_id' => null,
                'to_warehouse_id' => $warehouseId,
                'source_type' => $sourceType,
                'source_id' => $sourceId,
                'movement_date' => $movementDate,
            ]);
        }
    }

    /**
     * Consume stock FIFO. Returns [movement, total_cogs, allocations[]].
     * Rejects negative stock by default.
     */
    public function stockOut(Item $item, ?int $warehouseId, string $qtyBase, string $sourceType, int $sourceId, $movementDate, ?string $idempotencyKey = null, ?array $serials = null, ?int $userId = null, array $opts = []): array
    {
        if (!$item->managesStock()) {
            return [null, '0.00', []];
        }
        if (bccomp($qtyBase, '0', 4) <= 0) {
            throw ValidationException::withMessages(['qty' => 'Qty harus > 0.']);
        }

        return DB::transaction(function () use ($item, $warehouseId, $qtyBase, $sourceType, $sourceId, $movementDate, $idempotencyKey, $serials, $userId, $opts) {
            Item::whereKey($item->id)->lockForUpdate()->first();
            if ($idempotencyKey) {
                $existing = StockMovement::where('idempotency_key', $idempotencyKey)->lockForUpdate()->with('allocations')->first();
                if ($existing) {
                    $total = '0.00';
                    foreach ($existing->allocations as $a) $total = bcadd($total, (string) $a->total_cost, 2);
                    return [$existing, $total, $existing->allocations->all()];
                }
            }

            $available = $this->balance($item->id, $warehouseId);
            if (bccomp($available, $qtyBase, 4) < 0 && !($opts['allow_negative'] ?? false)) {
                throw ValidationException::withMessages(['qty' => "Stok tidak cukup untuk item {$item->code}. Tersedia {$available}, diminta {$qtyBase}."]);
            }

            // Serial validation
            $serialRecords = [];
            if (!$item->is_serialized && $serials) {
                throw ValidationException::withMessages(['serial' => "Item {$item->code} bukan item berserial."]);
            }
            if ($item->is_serialized) {
                if (!$serials || count($serials) === 0) {
                    throw ValidationException::withMessages(['serial' => "Item {$item->code} wajib serial."]);
                }
                $serials = $this->normalizeSerials($serials);
                $this->assertSerialQuantity($item, $qtyBase, $serials);

                $expectedSourceType = $opts['serial_source_type'] ?? null;
                $expectedSourceId = $opts['serial_source_id'] ?? null;
                if (($expectedSourceType !== null) !== ($expectedSourceId !== null)) {
                    throw ValidationException::withMessages(['serial' => 'Sumber dokumen serial tidak lengkap.']);
                }

                foreach ($serials as $sn) {
                    $rec = SerialNumber::where('item_id', $item->id)->where('serial_number', $sn)->lockForUpdate()->first();
                    if (!$rec || $rec->status !== 'in_stock') {
                        throw ValidationException::withMessages(['serial' => "Serial {$sn} tidak tersedia di stok."]);
                    }
                    if ($warehouseId !== null && (int) ($rec->warehouse_id ?? 0) !== (int) $warehouseId) {
                        throw ValidationException::withMessages(['serial' => "Serial {$sn} bukan di gudang ini."]);
                    }
                    if ($expectedSourceType !== null && $rec->source_type !== $expectedSourceType) {
                        throw ValidationException::withMessages(['serial' => "Serial {$sn} bukan berasal dari dokumen {$expectedSourceType}."]);
                    }
                    if ($expectedSourceId !== null && (int) $rec->source_id !== (int) $expectedSourceId) {
                        throw ValidationException::withMessages(['serial' => "Serial {$sn} bukan berasal dari dokumen asal yang dipilih."]);
                    }
                    $serialRecords[] = $rec;
                }
            }

            $remaining = $qtyBase;
            $totalCogs = '0.00';
            $allocations = [];

            $layers = CostLayer::where('item_id', $item->id)
                ->where('is_active', true)
                ->where('qty_remaining', '>', 0)
                ->when($warehouseId, fn ($q) => $q->where('warehouse_id', $warehouseId))
                ->orderBy('layer_date')->orderBy('id')
                ->lockForUpdate()
                ->get();

            // Create movement first (need id for allocations)
            $movement = StockMovement::create([
                'item_id' => $item->id,
                'warehouse_id' => $warehouseId,
                'qty_base' => bcmul($qtyBase, '-1', 4),
                'qty_unit' => (string) ($opts['qty_unit'] ?? $qtyBase),
                'conversion_factor' => (string) ($opts['conversion_factor'] ?? '1'),
                'unit_cost' => '0',
                'total_cost' => '0',
                'source_type' => $sourceType,
                'source_id' => $sourceId,
                'movement_date' => $movementDate,
                'user_id' => $userId,
                'idempotency_key' => $idempotencyKey,
            ]);

            foreach ($layers as $layer) {
                if (bccomp($remaining, '0', 4) <= 0) break;
                $take = bccomp((string) $layer->qty_remaining, $remaining, 4) >= 0 ? $remaining : (string) $layer->qty_remaining;
                $cost = bcmul($take, (string) $layer->unit_cost, 2);
                $layer->qty_remaining = bcsub((string) $layer->qty_remaining, $take, 4);
                $layer->save();

                $alloc = CostLayerAllocation::create([
                    'stock_movement_id' => $movement->id,
                    'cost_layer_id' => $layer->id,
                    'qty' => $take,
                    'unit_cost' => $layer->unit_cost,
                    'total_cost' => $cost,
                ]);
                $allocations[] = $alloc;
                $totalCogs = bcadd($totalCogs, $cost, 2);
                $remaining = bcsub($remaining, $take, 4);
            }

            if (bccomp($remaining, '0', 4) > 0) {
                // Should not happen if balance check passed, unless allow_negative
                if (!($opts['allow_negative'] ?? false)) {
                    throw new RuntimeException('FIFO layer habis sebelum qty terpenuhi.');
                }
                // Negative stock path: cost at master cost_price (PROJECT_DESIGN fallback, documented)
                $fallbackCost = bcmul($remaining, (string) ($item->cost_price ?? 0), 2);
                $totalCogs = bcadd($totalCogs, $fallbackCost, 2);
            }

            $avgUnit = bccomp($qtyBase, '0', 4) > 0 ? bcdiv($totalCogs, $qtyBase, 4) : '0';
            $movement->unit_cost = $avgUnit;
            $movement->total_cost = $totalCogs;
            $movement->save();

            if ($item->is_serialized) {
                $targetStatus = $opts['serial_status'] ?? 'sold';
                if ($targetStatus === 'in_stock' && empty($opts['serial_to_warehouse_id'])) {
                    throw ValidationException::withMessages(['serial' => 'Gudang tujuan serial transfer wajib diisi.']);
                }
                foreach ($serialRecords as $rec) {
                    $fromWh = $rec->warehouse_id;
                    $fromStatus = $rec->status;
                    $toWh = null;
                    if ($targetStatus === 'returned') {
                        $rec->status = 'returned';
                        $rec->warehouse_id = null;
                        $rec->sold_type = null;
                        $rec->sold_id = null;
                    } elseif ($targetStatus === 'in_stock') {
                        $rec->status = 'in_stock';
                        $rec->warehouse_id = (int) $opts['serial_to_warehouse_id'];
                        $rec->sold_type = null;
                        $rec->sold_id = null;
                        $toWh = (int) $opts['serial_to_warehouse_id'];
                    } else {
                        $rec->status = $targetStatus;
                        $rec->sold_type = $sourceType;
                        $rec->sold_id = $sourceId;
                    }
                    $rec->save();
                    SerialMovement::create([
                        'serial_number_id' => $rec->id,
                        'from_status' => $fromStatus,
                        'to_status' => $targetStatus,
                        'from_warehouse_id' => $fromWh,
                        'to_warehouse_id' => $toWh,
                        'source_type' => $sourceType,
                        'source_id' => $sourceId,
                        'movement_date' => $movementDate,
                    ]);
                }
            }

            return [$movement, $totalCogs, $allocations];
        });
    }

    /**
     * Return stock from a sale/purchase: restores qty to original layers when possible.
     * $originAllocations: CostLayerAllocation[] from original movement (optional).
     */
    public function stockReturn(Item $item, ?int $warehouseId, string $qtyBase, string $sourceType, int $sourceId, $movementDate, ?string $idempotencyKey = null, ?array $originAllocations = null, ?string $fallbackUnitCost = null, ?array $serials = null, ?int $userId = null, array $opts = []): array
    {
        if (!$item->managesStock()) {
            return [null, '0.00'];
        }
        if (bccomp($qtyBase, '0', 4) <= 0) {
            throw ValidationException::withMessages(['qty' => 'Qty retur harus > 0.']);
        }
        return DB::transaction(function () use ($item, $warehouseId, $qtyBase, $sourceType, $sourceId, $movementDate, $idempotencyKey, $originAllocations, $fallbackUnitCost, $serials, $userId, $opts) {
            Item::whereKey($item->id)->lockForUpdate()->first();
            if ($idempotencyKey) {
                $existing = StockMovement::where('idempotency_key', $idempotencyKey)->lockForUpdate()->first();
                if ($existing) return [$existing, (string) $existing->total_cost];
            }

            $serialRecords = [];
            if (!$item->is_serialized && $serials) {
                throw ValidationException::withMessages(['serial' => "Item {$item->code} bukan item berserial."]);
            }
            if ($item->is_serialized) {
                if (!$serials || count($serials) === 0) {
                    throw ValidationException::withMessages(['serial' => "Item {$item->code} wajib serial untuk retur."]);
                }
                $serials = $this->normalizeSerials($serials);
                $this->assertSerialQuantity($item, $qtyBase, $serials);
                $expectedType = $opts['serial_source_type'] ?? null;
                $expectedId = $opts['serial_source_id'] ?? null;
                if (!$expectedType || $expectedId === null) {
                    throw ValidationException::withMessages(['serial' => 'Sumber dokumen penjualan untuk retur serial wajib jelas.']);
                }
                foreach ($serials as $sn) {
                    $rec = SerialNumber::where('item_id', $item->id)->where('serial_number', $sn)->lockForUpdate()->first();
                    if (!$rec) {
                        throw ValidationException::withMessages(['serial' => "Serial {$sn} tidak terdaftar untuk item {$item->code}."]);
                    }
                    if ($rec->status !== 'sold') {
                        throw ValidationException::withMessages(['serial' => "Serial {$sn} tidak dapat diretur karena statusnya {$rec->status}."]);
                    }
                    if ($rec->sold_type !== $expectedType || (int) $rec->sold_id !== (int) $expectedId) {
                        throw ValidationException::withMessages(['serial' => "Serial {$sn} bukan berasal dari dokumen penjualan yang sedang diretur."]);
                    }
                    $serialRecords[] = $rec;
                }
            }

            $remaining = $qtyBase;
            $totalRestore = '0.00';
            $movement = StockMovement::create([
                'item_id' => $item->id,
                'warehouse_id' => $warehouseId,
                'qty_base' => $qtyBase,
                'qty_unit' => (string) ($opts['qty_unit'] ?? $qtyBase),
                'conversion_factor' => (string) ($opts['conversion_factor'] ?? '1'),
                'unit_cost' => '0',
                'total_cost' => '0',
                'source_type' => $sourceType,
                'source_id' => $sourceId,
                'movement_date' => $movementDate,
                'user_id' => $userId,
                'idempotency_key' => $idempotencyKey,
            ]);

            if ($originAllocations) {
                // Restore LIFO of original consumption? Policy: reverse order of allocations so last consumed restored first.
                // Deterministic: iterate allocations in reverse id order.
                $allocs = collect($originAllocations)->sortByDesc('id')->values();
                foreach ($allocs as $alloc) {
                    if (bccomp($remaining, '0', 4) <= 0) break;
                    $layer = CostLayer::whereKey($alloc->cost_layer_id)->lockForUpdate()->first();
                    if (!$layer) continue;
                    $take = bccomp((string) $alloc->qty, $remaining, 4) >= 0 ? $remaining : (string) $alloc->qty;
                    $cost = bcmul($take, (string) $alloc->unit_cost, 2);
                    $layer->qty_remaining = bcadd((string) $layer->qty_remaining, $take, 4);
                    $layer->save();
                    CostLayerAllocation::create([
                        'stock_movement_id' => $movement->id,
                        'cost_layer_id' => $layer->id,
                        'qty' => $take,
                        'unit_cost' => $alloc->unit_cost,
                        'total_cost' => $cost,
                    ]);
                    $totalRestore = bcadd($totalRestore, $cost, 2);
                    $remaining = bcsub($remaining, $take, 4);
                }
            }

            if (bccomp($remaining, '0', 4) > 0) {
                $unitCost = $fallbackUnitCost ?? (string) ($item->cost_price ?? 0);
                $layer = CostLayer::create([
                    'item_id' => $item->id,
                    'warehouse_id' => $warehouseId,
                    'source_type' => $sourceType,
                    'source_id' => $sourceId,
                    'layer_date' => $movementDate,
                    'qty_original' => $remaining,
                    'qty_remaining' => $remaining,
                    'unit_cost' => $unitCost,
                    'total_cost_original' => bcmul($remaining, $unitCost, 2),
                    'is_active' => true,
                ]);
                $cost = bcmul($remaining, $unitCost, 2);
                CostLayerAllocation::create([
                    'stock_movement_id' => $movement->id,
                    'cost_layer_id' => $layer->id,
                    'qty' => $remaining,
                    'unit_cost' => $unitCost,
                    'total_cost' => $cost,
                ]);
                $totalRestore = bcadd($totalRestore, $cost, 2);
                $movement->cost_layer_id = $layer->id;
                $remaining = '0.0000';
            }

            $avg = bccomp($qtyBase, '0', 4) > 0 ? bcdiv($totalRestore, $qtyBase, 4) : '0';
            $movement->unit_cost = $avg;
            $movement->total_cost = $totalRestore;
            $movement->save();

            if ($item->is_serialized) {
                foreach ($serialRecords as $rec) {
                    $from = $rec->status;
                    $rec->status = 'in_stock';
                    $rec->warehouse_id = $warehouseId;
                    $rec->sold_type = null;
                    $rec->sold_id = null;
                    $rec->save();
                    SerialMovement::create([
                        'serial_number_id' => $rec->id,
                        'from_status' => $from,
                        'to_status' => 'in_stock',
                        'from_warehouse_id' => null,
                        'to_warehouse_id' => $warehouseId,
                        'source_type' => $sourceType,
                        'source_id' => $sourceId,
                        'movement_date' => $movementDate,
                    ]);
                }
            }

            return [$movement, $totalRestore];
        });
    }

    public function reverseMovement(StockMovement $movement, string $sourceType, int $sourceId, $movementDate, ?int $userId = null): StockMovement
    {
        // Simple reversal: create opposite movement, restore/consume layers via allocations
        return DB::transaction(function () use ($movement, $sourceType, $sourceId, $movementDate, $userId) {
            $item = Item::whereKey($movement->item_id)->lockForUpdate()->firstOrFail();
            $qty = bcmul((string) $movement->qty_base, '-1', 4);

            $rev = StockMovement::create([
                'item_id' => $movement->item_id,
                'warehouse_id' => $movement->warehouse_id,
                'qty_base' => $qty,
                'qty_unit' => $movement->qty_unit,
                'conversion_factor' => $movement->conversion_factor,
                'unit_cost' => $movement->unit_cost,
                'total_cost' => bcmul((string) $movement->total_cost, '-1', 2),
                'source_type' => $sourceType,
                'source_id' => $sourceId,
                'cost_layer_id' => $movement->cost_layer_id,
                'reverses_movement_id' => $movement->id,
                'movement_date' => $movementDate,
                'user_id' => $userId,
            ]);

            foreach ($movement->allocations()->get() as $alloc) {
                $layer = CostLayer::whereKey($alloc->cost_layer_id)->lockForUpdate()->first();
                if (!$layer) continue;
                if (bccomp((string) $movement->qty_base, '0', 4) > 0) {
                    // reversing a stock-in: consume from that layer
                    $layer->qty_remaining = bcsub((string) $layer->qty_remaining, (string) $alloc->qty, 4);
                } else {
                    $layer->qty_remaining = bcadd((string) $layer->qty_remaining, (string) $alloc->qty, 4);
                }
                $layer->save();
                CostLayerAllocation::create([
                    'stock_movement_id' => $rev->id,
                    'cost_layer_id' => $layer->id,
                    'qty' => $alloc->qty,
                    'unit_cost' => $alloc->unit_cost,
                    'total_cost' => $alloc->total_cost,
                ]);
            }
            return $rev;
        });
    }

    public function stockCard(int $itemId, ?int $warehouseId, string $fromDate, string $toDate): array
    {
        $opening = StockMovement::where('item_id', $itemId)
            ->when($warehouseId, fn ($q) => $q->where('warehouse_id', $warehouseId))
            ->where('movement_date', '<', $fromDate . ' 00:00:00')
            ->sum('qty_base');
        $rows = StockMovement::where('item_id', $itemId)
            ->when($warehouseId, fn ($q) => $q->where('warehouse_id', $warehouseId))
            ->whereBetween('movement_date', [$fromDate . ' 00:00:00', $toDate . ' 23:59:59'])
            ->orderBy('movement_date')->orderBy('id')
            ->get();
        $running = bcadd((string) $opening, '0', 4);
        $result = [];
        foreach ($rows as $r) {
            $running = bcadd($running, (string) $r->qty_base, 4);
            $result[] = [
                'date' => $r->movement_date,
                'source' => $r->source_type . '#' . $r->source_id,
                'in' => bccomp((string) $r->qty_base, '0', 4) > 0 ? (string) $r->qty_base : '0',
                'out' => bccomp((string) $r->qty_base, '0', 4) < 0 ? bcmul((string) $r->qty_base, '-1', 4) : '0',
                'balance' => $running,
                'unit_cost' => (string) $r->unit_cost,
                'total_cost' => (string) $r->total_cost,
            ];
        }
        return ['opening' => bcadd((string) $opening, '0', 4), 'rows' => $result];
    }
}
