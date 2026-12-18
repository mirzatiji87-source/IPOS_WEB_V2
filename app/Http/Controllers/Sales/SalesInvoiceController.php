<?php
namespace App\Http\Controllers\Sales;

use App\Http\Controllers\Controller;
use App\Http\Requests\Sales\StoreSalesInvoiceRequest;
use App\Models\Customer;
use App\Models\CustomerCredit;
use App\Models\CustomerCreditAllocation;
use App\Models\Item;
use App\Models\SalesInvoice;
use App\Models\SalesInvoiceItem;
use App\Models\SalesInvoicePayment;
use App\Models\SalesInvoiceSalesperson;
use App\Models\SalesOrder;
use App\Models\Salesperson;
use App\Models\Warehouse;
use App\Services\AccountingIntegrationService;
use App\Services\CommissionService;
use App\Services\DocumentNumberService;
use App\Services\DpAllocationService;
use App\Services\Money;
use App\Services\PointService;
use App\Services\StockService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;

class SalesInvoiceController extends Controller
{
    public function __construct(
        private DocumentNumberService $numbers,
        private StockService $stock,
        private PointService $points,
        private CommissionService $commission,
        private DpAllocationService $dp,
        private AccountingIntegrationService $acct,
    ) {}

    public function index(Request $request)
    {
        $this->authorize('sales.view');
        $q = SalesInvoice::with('customer')->when($request->search, fn ($qq) => $qq->where('document_number', 'like', "%{$request->search}%"))
            ->when($request->channel, fn ($qq) => $qq->where('channel', $request->channel));
        return Inertia::render('Sales/Invoices', ['invoices' => $this->paginateProps($q->latest('posted_at')), 'customers' => Customer::where('is_active', true)->get(), 'items' => Item::where('is_active', true)->orderBy('name')->get(), 'salespeople' => Salesperson::where('is_active', true)->get(), 'warehouses' => Warehouse::where('is_active', true)->get(), 'units' => \App\Models\Unit::where('is_active', true)->orderBy('name')->get(), 'orders' => SalesOrder::with('items.item')->where('status', 'open')->latest()->get(), 'filters' => $request->only('search','channel')]);
    }
    public function show(SalesInvoice $salesInvoice)
    {
        $this->authorize('sales.view');
        $salesInvoice->load(['customer','items.item','salespeople.salesperson','directPayments']);
        return Inertia::render('Sales/InvoiceDetail', ['invoice' => $salesInvoice]);
    }

    public function pos(Request $request)
    {
        $this->authorize('sales.pos');
        return Inertia::render('Sales/POS', [
            'items' => Item::with('baseUnit')->where('is_active', true)->orderBy('name')->get(),
            'customers' => Customer::where('is_active', true)->get(),
            'salespeople' => Salesperson::where('is_active', true)->get(),
            'warehouses' => Warehouse::where('is_active', true)->get(),
            'taxes' => \App\Models\Tax::where('is_active', true)->orderBy('code')->get(['id','code','name','rate_percent','effective_from','effective_to']),
            'banks' => \App\Models\Bank::where('is_active', true)->get(['id','code','name']),
        ]);
    }

    /**
     * Read-only totals preview for POS. Uses the same per-line pricing helper as store().
     */
    public function posQuote(Request $request)
    {
        $this->authorize('sales.pos');
        $data = $request->validate([
            'transaction_date' => 'required|date',
            'customer_id' => 'nullable|exists:customers,id',
            'tax_code' => 'nullable|string|max:50',
            'items' => 'required|array|min:1',
            'items.*.item_id' => 'required|exists:items,id',
            'items.*.qty_unit' => 'required|numeric|gt:0',
            'items.*.unit_price' => 'required|numeric|min:0',
            'items.*.discount_percent' => 'nullable|numeric|min:0|max:100',
        ]);

        $customer = !empty($data['customer_id']) ? Customer::find($data['customer_id']) : null;
        $taxRate = !empty($data['tax_code']) ? \App\Models\Tax::rateFor($data['tax_code'], $data['transaction_date']) : 0;
        $subtotal = '0.00'; $discountTotal = '0.00'; $taxTotal = '0.00'; $grand = '0.00';
        $lines = [];
        foreach ($data['items'] as $idx => $row) {
            $item = Item::findOrFail($row['item_id']);
            $unitId = (int) ($item->base_unit_id ?? $item->sale_unit_id ?? 0);
            $factor = $item->conversionFactorToBase($unitId);
            $qtyBase = bcmul((string) $row['qty_unit'], $factor, 4);
            $p = $this->lineAmounts($item, $row, $qtyBase, $customer, $data['transaction_date'], $taxRate);
            $subtotal = bcadd($subtotal, $p['lineGross'], 2);
            $discountTotal = bcadd($discountTotal, $p['discAmt'], 2);
            $taxTotal = bcadd($taxTotal, $p['taxAmt'], 2);
            $grand = bcadd($grand, $p['lineTotal'], 2);
            $lines[] = [
                'index' => $idx,
                'item_id' => $item->id,
                'qty_base' => $qtyBase,
                'line_gross' => $p['lineGross'],
                'discount_amount' => $p['discAmt'],
                'tax_amount' => $p['taxAmt'],
                'line_total' => $p['lineTotal'],
            ];
        }

        return response()->json([
            'subtotal' => $subtotal,
            'discount_amount' => $discountTotal,
            'tax_rate' => $taxRate,
            'tax_amount' => $taxTotal,
            'grand_total' => $grand,
            'lines' => $lines,
        ]);
    }

    /**
     * Shared per-line gross/discount/tax calculation for store() and posQuote().
     * @return array{lineGross:string,afterDisc:string,discAmt:string,taxAmt:string,lineTotal:string}
     */
    private function lineAmounts(Item $item, array $row, string $qtyBase, ?Customer $customer, string $transactionDate, float $taxRate): array
    {
        $lineGross = bcmul((string) $row['qty_unit'], (string) $row['unit_price'], 2);
        $percents = [];
        if (!empty($row['discount_percent'])) $percents[] = (string) $row['discount_percent'];
        $tierPercents = $item->tiersDiscountPercent($qtyBase);
        $percents = array_merge($percents, $tierPercents);
        $periodDisc = $item->discountPeriods()
            ->where('is_active', true)
            ->whereDate('start_date', '<=', $transactionDate)
            ->whereDate('end_date', '>=', $transactionDate)
            ->first();
        if ($periodDisc) $percents[] = (string) $periodDisc->discount_percent;
        if ($customer && $customer->group && bccomp((string) $customer->group->discount_percent, '0', 4) > 0) {
            $percents[] = (string) $customer->group->discount_percent;
        }

        $afterDisc = Money::applyPercentChain($lineGross, $percents);
        $discAmt = bcsub($lineGross, $afterDisc, 2);
        $taxAmt = $taxRate > 0 ? Money::applyPercent($afterDisc, (string) $taxRate) : '0.00';
        $lineTotal = bcadd($afterDisc, $taxAmt, 2);

        return ['lineGross' => $lineGross, 'afterDisc' => $afterDisc, 'discAmt' => $discAmt, 'taxAmt' => $taxAmt, 'lineTotal' => $lineTotal];
    }

    public function store(StoreSalesInvoiceRequest $request)
    {
        $data = $request->validated();

        $invoice = DB::transaction(function () use ($data, $request) {
            if (!empty($data['idempotency_key'])) {
                $ex = SalesInvoice::where('idempotency_key', $data['idempotency_key'])->lockForUpdate()->first();
                if ($ex) return $ex;
            }
            $so = null;
            if (!empty($data['sales_order_id'])) {
                $so = SalesOrder::whereKey($data['sales_order_id'])->lockForUpdate()->firstOrFail();
            }
            if (!$so) {
                foreach ($data['items'] as $it) {
                    if (!empty($it['sales_order_item_id'])) {
                        $preSoi = \App\Models\SalesOrderItem::find($it['sales_order_item_id']);
                        if ($preSoi) {
                            $so = SalesOrder::whereKey($preSoi->sales_order_id)->lockForUpdate()->firstOrFail();
                        }
                        break;
                    }
                }
            }
            $customerId = $data['customer_id'] ?? null;
            if ($so) {
                if ($so->status !== 'open') {
                    throw ValidationException::withMessages(['sales_order_id' => 'Sales Order sudah dibatalkan/dipenuhi.']);
                }
                if ($customerId && (int) $customerId !== (int) $so->customer_id) {
                    throw ValidationException::withMessages(['customer_id' => 'Pelanggan tidak sesuai dengan Sales Order.']);
                }
                if (!$customerId) $customerId = $so->customer_id;
            }
            $customer = !empty($customerId) ? Customer::whereKey($customerId)->lockForUpdate()->first() : null;
            $invoice = SalesInvoice::create([
                'document_number' => $this->numbers->next($data['channel'] === 'pos' ? 'POS' : 'INV', $data['channel'] === 'pos' ? 'POS-' : 'INV-', 6),
                'transaction_date' => $data['transaction_date'],
                'due_date' => $data['due_date'] ?? null,
                'customer_id' => $customer?->id,
                'customer_code' => $customer?->code,
                'customer_name' => $customer?->name,
                'sales_order_id' => $so?->id,
                'warehouse_id' => $data['warehouse_id'] ?? null,
                'channel' => $data['channel'],
                'status' => 'posted', 'posted_at' => now(),
                'tax_code' => $data['tax_code'] ?? null,
                'note' => $data['note'] ?? null,
                'created_by' => $request->user()->id,
                'idempotency_key' => $data['idempotency_key'] ?? null,
            ]);
            $taxRate = $invoice->tax_code ? \App\Models\Tax::rateFor($invoice->tax_code, $data['transaction_date']) : 0;
            $subtotal = '0.00'; $discountTotal = '0.00'; $taxTotal = '0.00'; $grand = '0.00'; $cogsTotal = '0.00';
            $eligibleForPoints = '0.00';

            foreach ($data['items'] as $row) {
                $item = Item::findOrFail($row['item_id']);
                $unitId = !empty($row['unit_id']) ? (int) $row['unit_id'] : (int) ($item->base_unit_id ?? $item->sale_unit_id ?? 0);
                $factor = $item->conversionFactorToBase($unitId);
                $qtyBase = bcmul((string) $row['qty_unit'], $factor, 4);
                $whId = $row['warehouse_id'] ?? $data['warehouse_id'] ?? null;

                // SO fulfillment
                if ($so && empty($row['sales_order_item_id'])) {
                    throw ValidationException::withMessages(['items' => 'Setiap item penjualan dari SO wajib dipilih dari baris Sales Order.']);
                }
                if (!empty($row['sales_order_item_id'])) {
                    $soi = \App\Models\SalesOrderItem::whereKey($row['sales_order_item_id'])->lockForUpdate()->firstOrFail();
                    if (!$so || (int) $soi->sales_order_id !== (int) $so->id) {
                        throw ValidationException::withMessages(['items' => 'Item SO tidak sesuai dengan Sales Order yang dipilih.']);
                    }
                    if ((int) $soi->item_id !== (int) $item->id) {
                        throw ValidationException::withMessages(['items' => 'Item tidak sesuai dengan item Sales Order.']);
                    }
                    $remaining = bcsub((string) $soi->qty_base, (string) $soi->invoiced_qty_base, 4);
                    if (bccomp($remaining, $qtyBase, 4) < 0) {
                        throw ValidationException::withMessages(['items' => 'Qty melebihi sisa Sales Order.']);
                    }
                    $soi->invoiced_qty_base = bcadd((string) $soi->invoiced_qty_base, $qtyBase, 4);
                    $soi->save();
                }

                // Multi-discount + tax via shared helper (same logic as posQuote)
                $pricing = $this->lineAmounts($item, $row, $qtyBase, $customer, $data['transaction_date'], $taxRate);
                $lineGross = $pricing['lineGross'];
                $afterDisc = $pricing['afterDisc'];
                $discAmt = $pricing['discAmt'];
                $taxAmt = $pricing['taxAmt'];
                $lineTotal = $pricing['lineTotal'];

                $sii = SalesInvoiceItem::create([
                    'sales_invoice_id' => $invoice->id,
                    'sales_order_item_id' => $row['sales_order_item_id'] ?? null,
                    'item_id' => $item->id, 'item_code' => $item->code, 'item_name' => $item->name,
                    'unit_id' => $unitId ?: null, 'warehouse_id' => $whId,
                    'qty_unit' => $row['qty_unit'], 'qty_base' => $qtyBase, 'conversion_factor' => $factor,
                    'unit_price' => $row['unit_price'],
                    'discount_percent' => $row['discount_percent'] ?? 0,
                    'discount_amount' => $discAmt,
                    'tax_rate' => $taxRate, 'tax_amount' => $taxAmt, 'line_total' => $lineTotal,
                    'unit_cogs' => '0', 'cogs_amount' => '0.00',
                    'earn_points' => $item->earn_points,
                    'serial_numbers' => $row['serial_numbers'] ?? null,
                ]);

                // Stock out (FIFO) for INV, keyed per invoice item row for deterministic returns
                $unitCogs = '0'; $cogsAmt = '0.00';
                $serials = !empty($row['serial_numbers']) ? array_map('trim', explode(',', $row['serial_numbers'])) : null;
                if ($item->managesStock()) {
                    [, $cogsAmt] = $this->stock->stockOut($item, $whId ? (int) $whId : null, $qtyBase, 'SalesInvoice', $invoice->id, $data['transaction_date'] . ' 00:00:00', 'sale:' . $invoice->id . ':sii:' . $sii->id, $serials, $request->user()->id, ['qty_unit' => (string) $row['qty_unit'], 'conversion_factor' => (string) $factor]);
                    $unitCogs = bccomp($qtyBase, '0', 4) > 0 ? bcdiv($cogsAmt, $qtyBase, 4) : '0';
                    $sii->update(['unit_cogs' => $unitCogs, 'cogs_amount' => $cogsAmt]);
                }
                $subtotal = bcadd($subtotal, $lineGross, 2);
                $discountTotal = bcadd($discountTotal, $discAmt, 2);
                $taxTotal = bcadd($taxTotal, $taxAmt, 2);
                $grand = bcadd($grand, $lineTotal, 2);
                $cogsTotal = bcadd($cogsTotal, $cogsAmt, 2);
                if ($item->earn_points) {
                    $eligibleForPoints = bcadd($eligibleForPoints, $afterDisc, 2);
                }
            }

            $invoice->update([
                'subtotal' => $subtotal, 'discount_amount' => $discountTotal,
                'tax_rate' => $taxRate, 'tax_amount' => $taxTotal, 'grand_total' => $grand,
                'cogs_amount' => $cogsTotal,
            ]);

            // Salespeople (max 4) + commission (BLOCKED formula -> null unless config)
            $spIds = $data['salesperson_ids'] ?? [];
            if (count($spIds) > 4) throw ValidationException::withMessages(['salesperson_ids' => 'Maksimal 4 sales per transaksi.']);
            $preserveSlots = $spIds !== [] && !array_is_list($spIds);
            $netExclTax = bcsub($grand, $taxTotal, 2);
            foreach ($spIds as $i => $sid) {
                $slot = $preserveSlots ? (int) $i : (int) $i + 1;
                if ($slot < 1 || $slot > 4) {
                    throw ValidationException::withMessages(['salesperson_ids' => 'Slot salesperson harus bernilai 1 sampai 4.']);
                }
                $sp = Salesperson::find($sid);
                $comm = $this->commission->calculate($spIds, $grand, $netExclTax, $sp?->commission_config, (int) $sid);
                SalesInvoiceSalesperson::create(['sales_invoice_id' => $invoice->id, 'salesperson_id' => $sid, 'slot' => $slot, 'commission_amount' => $comm]);
            }

            // Direct payments (POS)
            $paidDirect = '0.00';
            foreach ($data['payments'] ?? [] as $pay) {
                SalesInvoicePayment::create([
                    'sales_invoice_id' => $invoice->id,
                    'method' => $pay['method'], 'bank_id' => $pay['bank_id'] ?? null,
                    'reference' => $pay['reference'] ?? null, 'amount' => $pay['amount'],
                ]);
                $paidDirect = bcadd($paidDirect, (string) $pay['amount'], 2);
            }
            if (bccomp($paidDirect, $grand, 2) > 0) {
                throw ValidationException::withMessages(['payments' => 'Pembayaran langsung melebihi grand total.']);
            }
            $invoice->paid_amount = $paidDirect;
            $invoice->save();

            // Customer credit application (FIFO by created_at)
            if ($customer && ($data['use_customer_credit'] ?? false)) {
                $credits = CustomerCredit::where('customer_id', $customer->id)
                    ->whereIn('status', ['available', 'partially_used'])
                    ->where('available_amount', '>', 0)
                    ->orderBy('created_at')->orderBy('id')
                    ->lockForUpdate()->get();
                $remainingDue = bcsub($grand, $paidDirect, 2);
                $appliedCredit = '0.00';
                foreach ($credits as $credit) {
                    if (bccomp($remainingDue, '0', 2) <= 0) break;
                    $avail = (string) $credit->available_amount;
                    $apply = bccomp($avail, $remainingDue, 2) >= 0 ? $remainingDue : $avail;
                    CustomerCreditAllocation::create(['customer_credit_id' => $credit->id, 'sales_invoice_id' => $invoice->id, 'amount' => $apply]);
                    $credit->used_amount = bcadd((string) $credit->used_amount, $apply, 2);
                    $credit->available_amount = bcsub((string) $credit->available_amount, $apply, 2);
                    $credit->status = bccomp((string) $credit->available_amount, '0', 2) <= 0 ? 'used' : 'partially_used';
                    $credit->save();
                    $appliedCredit = bcadd($appliedCredit, $apply, 2);
                    $remainingDue = bcsub($remainingDue, $apply, 2);
                }
                $invoice->credit_applied_amount = $appliedCredit;
                $invoice->save();
            }

            // Points redeem
            $pointsRedeemed = '0.00';
            if ($customer && !empty($data['points_redeem']) && bccomp((string) $data['points_redeem'], '0', 2) > 0) {
                $value = $this->points->redeemValue((string) $data['points_redeem']);
                if ($value === null) {
                    throw ValidationException::withMessages(['points_redeem' => 'Nilai tukar point belum diatur (BLOCKED).']);
                }
                $remainingForPoints = bcsub(bcsub($grand, (string) $invoice->paid_amount, 2), (string) $invoice->credit_applied_amount, 2);
                if (bccomp($value, $remainingForPoints, 2) > 0) {
                    throw ValidationException::withMessages(['points_redeem' => 'Nilai point melebihi sisa tagihan.']);
                }
                $this->points->redeem($customer->id, (string) $data['points_redeem'], 'SalesInvoice', $invoice->id, 'point-redeem:' . $invoice->id);
                $pointsRedeemed = (string) $data['points_redeem'];
                // Point value treated as additional payment (documented PROJECT_DESIGN until tax rule BLOCKED)
                $invoice->paid_amount = bcadd((string) $invoice->paid_amount, $value, 2);
                $invoice->points_redeemed = $pointsRedeemed;
                $invoice->save();
            }

            $invoice->recalcOutstanding();

            if ($customer && $customer->credit_limit !== null && bccomp((string) $customer->credit_limit, '0', 2) > 0) {
                $exposure = (string) $invoice->outstanding;
                foreach (SalesInvoice::where('customer_id', $customer->id)->where('status', 'posted')->where('id', '!=', $invoice->id)->pluck('outstanding') as $o) {
                    $exposure = bcadd($exposure, (string) $o, 2);
                }
                if (bccomp($exposure, (string) $customer->credit_limit, 2) > 0) {
                    throw ValidationException::withMessages(['customer_id' => "Batas kredit pelanggan terlampaui. Total outstanding {$exposure} melebihi limit {$customer->credit_limit}."]);
                }
            }

            // Points earn (only if configured)
            if ($customer) {
                $earnPts = $this->points->calculateEarn($eligibleForPoints);
                if ($earnPts && bccomp($earnPts, '0', 2) > 0) {
                    $this->points->earn($customer->id, $earnPts, 'SalesInvoice', $invoice->id, 'point-earn:' . $invoice->id);
                    $invoice->update(['points_earned' => $earnPts]);
                }
            }

            // SO status
            if ($invoice->sales_order_id) {
                $so = SalesOrder::find($invoice->sales_order_id);
                if ($so) {
                    $so->invoiced_amount = bcadd((string) $so->invoiced_amount, $grand, 2);
                    $allDone = $so->items()->get()->every(fn ($i) => bccomp((string) $i->invoiced_qty_base, (string) $i->qty_base, 4) >= 0);
                    $so->update(['status' => $allDone ? 'fulfilled' : 'open', 'invoiced_amount' => $so->invoiced_amount]);
                }
            }

            $this->dp->reallocateForCustomer($customer?->id);

            // Accounting revenue/COGS, direct payments, DP/credit settlements
            $invoice->refresh();
            $this->acct->salesPosted($invoice);
            $this->acct->salesInvoicePaymentPosted($invoice);
            $this->acct->syncSalesSettlements($invoice);

            return $invoice;
        });

        if ($data['channel'] === 'pos') {
            $target = $request->user()->can('sales.view')
                ? route('sales.invoices.show', $invoice)
                : route('sales.pos');
            return redirect()->to($target)->with('message', ['type' => 'success', 'text' => "Transaksi POS {$invoice->document_number} berhasil diposting."]);
        }
        return redirect()->route('sales.invoices.show', $invoice);
    }

    public function printReceipt(SalesInvoice $salesInvoice)
    {
        $this->authorize('sales.view');
        $salesInvoice->load(['customer','items','salespeople.salesperson']);
        $pdf = \Barryvdh\DomPDF\Facade\Pdf::loadView('sales.receipt', ['invoice' => $salesInvoice]);
        return $pdf->stream('receipt-' . $salesInvoice->document_number . '.pdf');
    }

    public function priceHistory(Request $request)
    {
        $this->authorize('sales.view');
        $q = \App\Models\SalesInvoiceItem::with('salesInvoice.customer')->when($request->item_id, fn ($qq) => $qq->where('item_id', $request->item_id))
            ->whereHas('salesInvoice', fn ($qq) => $qq->where('status', 'posted'))->orderByDesc('id');
        return Inertia::render('Sales/PriceHistory', ['history' => $this->paginateProps($q), 'items' => Item::orderBy('name')->get(['id','code','name']), 'filters' => $request->only('item_id')]);
    }
}
