<?php
namespace App\Http\Controllers\Sales;

use App\Http\Controllers\Controller;
use App\Models\Customer;
use App\Models\CustomerCredit;
use App\Models\Item;
use App\Models\PointSetting;
use App\Models\SalesInvoice;
use App\Models\SalesInvoiceItem;
use App\Models\SalesReturn;
use App\Models\SalesReturnItem;
use App\Models\StockMovement;
use App\Services\AccountingIntegrationService;
use App\Services\DocumentNumberService;
use App\Services\PointService;
use App\Services\StockService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;

class SalesReturnController extends Controller
{
    public function __construct(private DocumentNumberService $numbers, private StockService $stock, private PointService $points, private AccountingIntegrationService $acct) {}

    public function index(Request $request)
    {
        $this->authorize('sales.view');
        $q = SalesReturn::with(['customer','salesInvoice'])->latest();
        return Inertia::render('Sales/Returns', ['returns' => $this->paginateProps($q), 'customers' => Customer::where('is_active', true)->get(), 'invoices' => SalesInvoice::with('items.item')->where('status', 'posted')->latest()->get(), 'items' => Item::where('is_active', true)->orderBy('name')->get(['id','code','name','type'])]);
    }

    public function store(Request $request)
    {
        $this->authorize('sales.create');
        $data = $request->validate([
            'transaction_date' => 'required|date',
            'customer_id' => 'nullable|exists:customers,id',
            'sales_invoice_id' => 'nullable|exists:sales_invoices,id',
            'refund_method' => 'required|in:credit_memo,cash,e_money,bank_transfer',
            'reason' => 'nullable|string',
            'items' => 'required|array|min:1',
            'items.*.sales_invoice_item_id' => 'nullable|exists:sales_invoice_items,id',
            'items.*.item_id' => 'required|exists:items,id',
            'items.*.unit_id' => 'nullable|exists:units,id',
            'items.*.qty_unit' => 'required|numeric|gt:0',
            'items.*.serial_numbers' => 'nullable|string',
        ]);
        $ret = DB::transaction(function () use ($data, $request) {
            $customerId = $data['customer_id'] ?? null;
            $invoice = !empty($data['sales_invoice_id']) ? SalesInvoice::whereKey($data['sales_invoice_id'])->lockForUpdate()->firstOrFail() : null;
            if (!$invoice) {
                foreach ($data['items'] as $it) {
                    if (!empty($it['sales_invoice_item_id'])) {
                        $preSii = SalesInvoiceItem::find($it['sales_invoice_item_id']);
                        if ($preSii) {
                            $invoice = SalesInvoice::whereKey($preSii->sales_invoice_id)->lockForUpdate()->firstOrFail();
                        }
                        break;
                    }
                }
            }
            if ($invoice && $invoice->status !== 'posted') {
                throw ValidationException::withMessages(['sales_invoice_id' => 'Invoice belum diposting.']);
            }
            if ($invoice && !$customerId) $customerId = $invoice->customer_id;
            if ($invoice && !empty($data['customer_id']) && (int) $data['customer_id'] !== (int) $invoice->customer_id) {
                throw ValidationException::withMessages(['customer_id' => 'Pelanggan tidak sesuai dengan invoice.']);
            }
            if ($data['refund_method'] === 'credit_memo' && !$customerId) {
                throw ValidationException::withMessages(['customer_id' => 'Credit memo membutuhkan pelanggan.']);
            }

            $ret = SalesReturn::create([
                'document_number' => $this->numbers->next('SRET', 'SRET-', 6),
                'transaction_date' => $data['transaction_date'],
                'customer_id' => $customerId,
                'sales_invoice_id' => $invoice?->id,
                'refund_method' => $data['refund_method'],
                'status' => 'posted', 'posted_at' => now(),
                'reason' => $data['reason'] ?? null,
                'created_by' => $request->user()->id,
            ]);
            $grand = '0.00';
            foreach ($data['items'] as $idx => $row) {
                $item = Item::findOrFail($row['item_id']);
                $sii = null;
                $unitId = !empty($row['unit_id']) ? (int) $row['unit_id'] : (int) ($item->base_unit_id ?? 0);

                if ($invoice && empty($row['sales_invoice_item_id'])) {
                    throw ValidationException::withMessages(['items' => 'Setiap item retur wajib dipilih dari baris invoice yang dipilih.']);
                }
                if (!empty($row['sales_invoice_item_id'])) {
                    $sii = SalesInvoiceItem::whereKey($row['sales_invoice_item_id'])->lockForUpdate()->firstOrFail();
                    if ($invoice && (int) $sii->sales_invoice_id !== (int) $invoice->id) {
                        throw ValidationException::withMessages(['items' => 'Item retur bukan milik invoice yang dipilih.']);
                    }
                    if ((int) $sii->item_id !== (int) $item->id) {
                        throw ValidationException::withMessages(['items' => 'Item tidak sesuai dengan item invoice.']);
                    }
                    if (empty($row['unit_id']) && $sii->unit_id) $unitId = (int) $sii->unit_id;
                }
                $factor = $item->conversionFactorToBase($unitId);
                $qtyBase = bcmul((string) $row['qty_unit'], $factor, 4);
                $serials = !empty($row['serial_numbers']) ? array_map('trim', explode(',', (string) $row['serial_numbers'])) : null;

                if ($item->is_serialized) {
                    if (!$invoice || !$sii) {
                        throw ValidationException::withMessages(['items' => 'Retur item serial wajib terhubung ke invoice dan baris invoice asal.']);
                    }
                    if (!$serials) {
                        throw ValidationException::withMessages(['serial' => "Item {$item->code} wajib serial untuk retur."]);
                    }
                    $invoiceLineSerials = !empty($sii->serial_numbers) ? array_map('trim', explode(',', (string) $sii->serial_numbers)) : [];
                    foreach ($serials as $sn) {
                        if ($sn === '' || !in_array($sn, $invoiceLineSerials, true)) {
                            throw ValidationException::withMessages(['serial' => "Serial {$sn} bukan bagian dari baris invoice ini."]);
                        }
                    }
                }

                $unitPrice = (string) ($item->sale_price ?? 0);
                $lineTotal = bcmul((string) $row['qty_unit'], $unitPrice, 2);
                $originAllocations = null;
                $unitCogs = (string) ($item->cost_price ?? 0);
                $returnedPrior = '0.0000';

                if ($sii) {
                    $returnedPrior = (string) $sii->returned_qty_base;
                    $returnable = bcsub((string) $sii->qty_base, $returnedPrior, 4);
                    if (bccomp($returnable, $qtyBase, 4) < 0) {
                        throw ValidationException::withMessages(['items' => 'Qty retur melebihi yang dapat diretur.']);
                    }
                    $sii->returned_qty_base = bcadd($returnedPrior, $qtyBase, 4);
                    $sii->save();
                    $unitPrice = (string) $sii->unit_price;
                    $unitCogs = (string) $sii->unit_cogs;
                    $origLine = (string) $sii->line_total;
                    $origQty = (string) $sii->qty_base;
                    if (bccomp($origQty, '0', 4) > 0) {
                        $lineTotal = bcmul($origLine, bcdiv($qtyBase, $origQty, 8), 2);
                        if (bccomp($qtyBase, $returnable, 4) >= 0) {
                            $prevReturned = (string) SalesReturnItem::where('sales_invoice_item_id', $sii->id)
                                ->whereHas('salesReturn', fn ($q) => $q->where('status', 'posted'))
                                ->sum('line_total');
                            $remainingValue = bcsub($origLine, $prevReturned, 2);
                            if (bccomp($remainingValue, '0', 2) >= 0) {
                                $lineTotal = $remainingValue;
                            }
                        }
                    }
                    $origMovement = StockMovement::where('source_type', 'SalesInvoice')
                        ->where('source_id', $sii->sales_invoice_id)
                        ->where('idempotency_key', 'sale:' . $sii->sales_invoice_id . ':sii:' . $sii->id)
                        ->first();
                    if ($origMovement) {
                        $ordered = $origMovement->allocations()->orderByDesc('id')->get();
                        $skip = $returnedPrior;
                        $effective = [];
                        foreach ($ordered as $alloc) {
                            $aq = (string) $alloc->qty;
                            if (bccomp($skip, '0', 4) > 0) {
                                if (bccomp($skip, $aq, 4) >= 0) {
                                    $skip = bcsub($skip, $aq, 4);
                                    continue;
                                }
                                $aq = bcsub($aq, $skip, 4);
                                $skip = '0.0000';
                            }
                            $clone = clone $alloc;
                            $clone->qty = $aq;
                            $effective[] = $clone;
                        }
                        $originAllocations = $effective;
                    }
                }

                $itemRow = $ret->items()->create([
                    'sales_invoice_item_id' => $row['sales_invoice_item_id'] ?? null,
                    'item_id' => $item->id, 'unit_id' => $unitId ?: null,
                    'qty_unit' => $row['qty_unit'], 'qty_base' => $qtyBase, 'conversion_factor' => $factor,
                    'unit_price' => $unitPrice, 'unit_cogs' => $unitCogs, 'line_total' => $lineTotal,
                    'serial_numbers' => $row['serial_numbers'] ?? null,
                ]);

                if ($item->managesStock()) {
                    $whId = $sii?->warehouse_id ?? ($invoice?->warehouse_id ?? null);
                    [$mv, $restoredCost] = $this->stock->stockReturn($item, $whId ? (int) $whId : null, $qtyBase, 'SalesReturn', $ret->id, $data['transaction_date'] . ' 00:00:00', 'sret-stock:' . $ret->id . ':line:' . $itemRow->id, $originAllocations, $unitCogs, $serials, $request->user()->id, ['qty_unit' => (string) $row['qty_unit'], 'conversion_factor' => (string) $factor, 'serial_source_type' => 'SalesInvoice', 'serial_source_id' => $invoice?->id]);
                    if (bccomp($qtyBase, '0', 4) > 0 && bccomp($restoredCost, '0', 2) > 0) {
                        $unitCogs = bcdiv($restoredCost, $qtyBase, 4);
                        $itemRow->update(['unit_cogs' => $unitCogs]);
                    }
                }
                $grand = bcadd($grand, $lineTotal, 2);
            }
            $ret->update(['grand_total' => $grand]);

            if ($customerId && $invoice) {
                $earnSetting = PointSetting::current();
                if ($earnSetting->earn_enabled && bccomp((string) $invoice->points_earned, '0', 2) > 0) {
                    $ratio = bccomp((string) $invoice->grand_total, '0', 2) > 0 ? bcdiv($grand, (string) $invoice->grand_total, 8) : '0';
                    $revPoints = bcmul((string) $invoice->points_earned, $ratio, 2);
                    if (bccomp($revPoints, '0', 2) > 0) {
                        $this->points->reverseEarn((int) $customerId, $revPoints, 'SalesReturn', $ret->id, 'point-reverse:' . $ret->id);
                    }
                }
            }

            if ($data['refund_method'] === 'credit_memo' && $customerId && bccomp($grand, '0', 2) > 0) {
                CustomerCredit::create([
                    'customer_id' => $customerId,
                    'source_type' => 'SalesReturn',
                    'source_id' => $ret->id,
                    'amount' => $grand,
                    'used_amount' => '0.00',
                    'available_amount' => $grand,
                    'currency' => 'IDR',
                    'status' => 'available',
                    'idempotency_key' => 'credit:' . $ret->id,
                    'notes' => 'Credit memo dari ' . $ret->document_number,
                ]);
            }

            $ret->load('items.salesInvoiceItem');
            $this->acct->salesReturnPosted($ret);
            return $ret;
        });
        return $this->backWith('Retur jual ' . $ret->document_number . ' diposting.');
    }
}
