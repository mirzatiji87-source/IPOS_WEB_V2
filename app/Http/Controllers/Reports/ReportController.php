<?php
namespace App\Http\Controllers\Reports;

use App\Http\Controllers\Controller;
use App\Models\Account;
use App\Models\Customer;
use App\Models\Item;
use App\Models\Purchase;
use App\Models\PurchaseOrder;
use App\Models\PurchaseReturn;
use App\Models\SalesInvoice;
use App\Models\SalesOrder;
use App\Models\SalesReturn;
use App\Models\SerialNumber;
use App\Models\StockMovement;
use App\Models\Supplier;
use App\Services\ReportService;
use App\Services\StockService;
use Illuminate\Http\Request;
use Inertia\Inertia;

class ReportController extends Controller
{
    public function __construct(private ReportService $reports, private StockService $stock) {}

    private function period(Request $r): array
    {
        return [$r->query('from', now()->startOfMonth()->toDateString()), $r->query('to', now()->toDateString())];
    }

    public function master(Request $request)
    {
        $this->authorize('reports.view');
        [$from, $to] = $this->period($request);
        return Inertia::render('Reports/Master', [
            'items' => $this->paginateProps(Item::with(['brand','category'])->when($request->search, fn ($q) => $q->where('name', 'like', "%{$request->search}%"))),
            'suppliers' => Supplier::paginate(15),
            'customers' => Customer::paginate(15),
            'filters' => $request->only('search','from','to'),
        ]);
    }

    public function purchasing(Request $request)
    {
        $this->authorize('reports.view');
        [$from, $to] = $this->period($request);
        return Inertia::render('Reports/Purchasing', [
            'orders' => $this->paginateProps(PurchaseOrder::with('supplier')->whereBetween('transaction_date', [$from, $to])),
            'purchases' => $this->paginateProps(Purchase::with('supplier')->where('status', 'posted')->whereBetween('transaction_date', [$from, $to])),
            'returns' => $this->paginateProps(PurchaseReturn::with('supplier')->where('status', 'posted')->whereBetween('transaction_date', [$from, $to])),
            'filters' => ['from' => $from, 'to' => $to],
        ]);
    }

    public function sales(Request $request)
    {
        $this->authorize('reports.view');
        [$from, $to] = $this->period($request);
        $orders = $this->paginateProps(SalesOrder::with('customer')->whereBetween('transaction_date', [$from, $to]));
        $invoices = $this->paginateProps(SalesInvoice::with('customer')->where('status', 'posted')->whereBetween('transaction_date', [$from, $to]));
        $returns = $this->paginateProps(SalesReturn::with('customer')->where('status', 'posted')->whereBetween('transaction_date', [$from, $to]));
        // Per item sales
        $perItem = \App\Models\SalesInvoiceItem::whereHas('salesInvoice', fn ($q) => $q->where('status', 'posted')->whereBetween('transaction_date', [$from, $to]))
            ->selectRaw('item_id, item_code, item_name, SUM(qty_base) as qty, SUM(line_total) as total, SUM(cogs_amount) as cogs')
            ->groupBy('item_id','item_code','item_name')->orderByDesc('total')->limit(100)->get();
        // Per supplier sales (via purchase linkage is indirect; report purchase cost per supplier for period as proxy labeled clearly)
        $perSupplier = Purchase::where('status', 'posted')->whereBetween('transaction_date', [$from, $to])
            ->selectRaw('supplier_id, supplier_name, SUM(grand_total) as total')
            ->groupBy('supplier_id','supplier_name')->orderByDesc('total')->limit(100)->get();
        $perCustomer = $this->reports->customerSales($from, $to);
        // Commission
        $commission = \App\Models\SalesInvoiceSalesperson::with('salesperson')->whereHas('salesInvoice', fn ($q) => $q->where('status', 'posted')->whereBetween('transaction_date', [$from, $to]))
            ->get()->groupBy('salesperson_id')->map(function ($rows) {
                $first = $rows->first();
                $total = '0.00';
                foreach ($rows as $r) {
                    $total = bcadd($total, (string) ($r->commission_amount ?? '0'), 2);
                }
                return ['salesperson' => $first->salesperson, 'count' => $rows->count(), 'commission_total' => $total];
            })->values();
        // Card payments
        $cardPayments = \App\Models\SalesInvoicePayment::where('method', 'card')
            ->whereHas('salesInvoice', fn ($q) => $q->where('status', 'posted')->whereBetween('transaction_date', [$from, $to]))->get();
        $cardSalesPayments = \App\Models\SalesPayment::where('method', 'card')->where('status', 'posted')->whereBetween('transaction_date', [$from, $to])->get();

        return Inertia::render('Reports/Sales', compact('orders','invoices','returns','perItem','perCustomer','perSupplier','commission','cardPayments','cardSalesPayments') + ['filters' => ['from' => $from, 'to' => $to]]);
    }

    public function receivables(Request $request)
    {
        $this->authorize('reports.view');
        [$from, $to] = $this->period($request);
        $ar = $this->reports->arAging($to);
        $ap = $this->reports->apAging($to);
        $arMutations = \App\Models\SalesPayment::with(['customer','allocations.salesInvoice'])->where('status', 'posted')->whereBetween('transaction_date', [$from, $to])->orderBy('transaction_date')->get();
        $supplierPayments = \App\Models\SupplierPayment::with(['supplier','allocations.purchase'])->where('status', 'posted')->whereBetween('transaction_date', [$from, $to])->orderBy('transaction_date')->get();
        $arLedger = $this->reports->accountLedger('sales_accounts_receivable', $from, $to);
        $apLedger = $this->reports->accountLedger('purchase_accounts_payable', $from, $to);
        return Inertia::render('Reports/Receivables', ['arAging' => $ar, 'apAging' => $ap, 'arPayments' => $arMutations, 'apPayments' => $supplierPayments, 'arLedger' => $arLedger, 'apLedger' => $apLedger, 'filters' => ['from' => $from, 'to' => $to]]);
    }

    public function inventory(Request $request)
    {
        $this->authorize('reports.view');
        [$from, $to] = $this->period($request);
        $ins = StockMovement::with('item')->where('qty_base', '>', 0)->whereBetween('movement_date', [$from . ' 00:00:00', $to . ' 23:59:59'])->orderBy('movement_date')->paginate(20);
        $outs = StockMovement::with('item')->where('qty_base', '<', 0)->whereBetween('movement_date', [$from . ' 00:00:00', $to . ' 23:59:59'])->orderBy('movement_date')->paginate(20);
        $transfers = \App\Models\WarehouseTransfer::where('status', 'posted')->whereBetween('transaction_date', [$from, $to])->with('items.item')->orderBy('transaction_date')->paginate(20);
        $serials = SerialNumber::with('item')->when($request->search, fn ($q) => $q->where('serial_number', 'like', "%{$request->search}%"))->paginate(20);
        $serialHistory = \App\Models\SerialMovement::with('serialNumber.item')->orderByDesc('movement_date')->paginate(20);
        $low = Item::where('type', 'INV')->where('is_active', true)->get()->filter(function ($i) {
            $bal = $this->stock->balance($i->id);
            return bccomp($bal, (string) $i->min_stock, 4) <= 0 && bccomp((string) $i->min_stock, '0', 4) > 0;
        })->values();
        return Inertia::render('Reports/Inventory', ['ins' => $ins, 'outs' => $outs, 'transfers' => $transfers, 'serials' => $serials, 'serialHistory' => $serialHistory, 'lowStock' => $low, 'filters' => ['from' => $from, 'to' => $to]]);
    }

    public function accounting(Request $request)
    {
        $this->authorize('reports.view');
        [$from, $to] = $this->period($request);
        $gl = $this->reports->generalLedger($from, $to, $request->account_id ? (int) $request->account_id : null);
        $tb = $this->reports->trialBalance($from, $to);
        $is = $this->reports->incomeStatement($from, $to);
        $bs = $this->reports->balanceSheet($to);
        return Inertia::render('Reports/Accounting', ['gl' => $gl, 'trialBalance' => $tb, 'incomeStatement' => $is, 'balanceSheet' => $bs, 'accounts' => Account::orderBy('code')->get(), 'filters' => ['from' => $from, 'to' => $to]]);
    }

    public function export(Request $request, string $type)
    {
        $this->authorize('reports.view');
        [$from, $to] = $this->period($request);
        $rows = [];
        $headers = [];
        switch ($type) {
            case 'sales-per-customer':
                $headers = ['customer_id', 'customer_name', 'sales_total', 'returns_total', 'net_sales'];
                foreach ($this->reports->customerSales($from, $to) as $r) $rows[] = [$r['customer_id'], $r['customer_name'], $r['sales_total'], $r['returns_total'], $r['net_sales']];
                break;
            case 'sales-per-item':
                $headers = ['item_code', 'item_name', 'qty', 'line_total', 'cogs'];
                foreach (\App\Models\SalesInvoiceItem::whereHas('salesInvoice', fn ($q) => $q->where('status', 'posted')->whereBetween('transaction_date', [$from, $to]))->selectRaw('item_code, item_name, SUM(qty_base) as qty, SUM(line_total) as line_total, SUM(cogs_amount) as cogs')->groupBy('item_code', 'item_name')->get() as $r) {
                    $rows[] = [$r->item_code, $r->item_name, $r->qty, $r->line_total, $r->cogs];
                }
                break;
            case 'ar-aging':
                $headers = ['document_number', 'customer', 'due_date', 'outstanding', 'days_overdue', 'bucket'];
                foreach ($this->reports->arAging($to) as $r) {
                    $rows[] = [$r['invoice']->document_number, $r['invoice']->customer_name, optional($r['invoice']->due_date)->format('Y-m-d'), $r['invoice']->outstanding, $r['days_overdue'], $r['bucket']];
                }
                break;
            case 'ap-aging':
                $headers = ['document_number', 'supplier', 'due_date', 'outstanding', 'days_overdue', 'bucket'];
                foreach ($this->reports->apAging($to) as $r) {
                    $rows[] = [$r['purchase']->document_number, $r['purchase']->supplier_name, optional($r['purchase']->due_date)->format('Y-m-d'), $r['outstanding'], $r['days_overdue'], $r['bucket']];
                }
                break;
            case 'trial-balance':
                $headers = ['account_code', 'account_name', 'debit_balance', 'credit_balance'];
                foreach ($this->reports->trialBalance($from, $to)['rows'] as $r) {
                    $rows[] = [$r['account']->code, $r['account']->name, $r['debit_balance'], $r['credit_balance']];
                }
                break;
            case 'gl':
                $headers = ['account_code', 'account_name', 'journal_number', 'date', 'source', 'memo', 'debit', 'credit'];
                foreach ($this->reports->generalLedger($from, $to, $request->account_id ? (int) $request->account_id : null) as $g) {
                    foreach ($g['entries'] as $l) {
                        $rows[] = [$g['account']->code, $g['account']->name, $l->journalEntry?->document_number, optional($l->journalEntry?->transaction_date)->format('Y-m-d'), $l->journalEntry?->source_type . ' ' . $l->journalEntry?->source_number, $l->journalEntry?->memo, $l->debit, $l->credit];
                    }
                }
                break;
            case 'stock-movements':
                $headers = ['date', 'item_code', 'warehouse_id', 'source_type', 'source_id', 'qty_base', 'unit_cost', 'total_cost'];
                foreach (StockMovement::with('item')->whereBetween('movement_date', [$from . ' 00:00:00', $to . ' 23:59:59'])->orderBy('movement_date')->orderBy('id')->get() as $m) {
                    $rows[] = [optional($m->movement_date)->format('Y-m-d H:i:s'), $m->item?->code, $m->warehouse_id, $m->source_type, $m->source_id, $m->qty_base, $m->unit_cost, $m->total_cost];
                }
                break;
            default:
                abort(404);
        }
        $filename = 'laporan-' . $type . '-' . $from . '-' . $to . '.csv';
        return response()->streamDownload(function () use ($headers, $rows) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, $headers);
            foreach ($rows as $r) fputcsv($out, $r);
            fclose($out);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }
}
