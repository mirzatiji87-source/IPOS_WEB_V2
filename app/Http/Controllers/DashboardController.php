<?php
namespace App\Http\Controllers;

use App\Models\SalesInvoice;
use App\Models\Purchase;
use App\Models\StockMovement;
use App\Models\JournalEntry;
use Illuminate\Http\Request;
use Inertia\Inertia;

class DashboardController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();
        $canFinance = $user->can('reports.view') || $user->can('accounting.view');
        if (!$canFinance && $user->can('sales.pos')) {
            return redirect()->route('sales.pos');
        }
        $canLowStock = $canFinance || $user->can('inventory.view');
        if (!$canFinance && !$canLowStock) {
            abort(403, 'Dashboard membutuhkan izin laporan, akuntansi, atau inventori.');
        }

        $from = $request->query('from', now()->startOfMonth()->toDateString());
        $to = $request->query('to', now()->toDateString());
        $stats = ['from' => $from, 'to' => $to];
        $recentSales = [];
        $recentPurchases = [];

        if ($canFinance) {
            $stats['sales'] = (string) SalesInvoice::where('status', 'posted')->whereBetween('transaction_date', [$from, $to])->sum('grand_total');
            $stats['cogs'] = (string) SalesInvoice::where('status', 'posted')->whereBetween('transaction_date', [$from, $to])->sum('cogs_amount');
            $stats['purchases'] = (string) Purchase::where('status', 'posted')->whereBetween('transaction_date', [$from, $to])->sum('grand_total');
            $stats['ar_outstanding'] = (string) SalesInvoice::where('status', 'posted')->sum('outstanding');
            $stats['ap_outstanding'] = Purchase::where('status', 'posted')->get()->reduce(fn ($c, $p) => bcadd($c, $p->outstanding(), 2), '0.00');
            $recentSales = SalesInvoice::with('customer:id,name')->where('status', 'posted')->latest('posted_at')->limit(10)->get();
            $recentPurchases = Purchase::with('supplier:id,name')->where('status', 'posted')->latest('posted_at')->limit(10)->get();
        }

        if ($canLowStock) {
            $stats['low_stock_count'] = \App\Models\Item::where('type', 'INV')->where('is_active', true)->get()
                ->filter(function ($item) {
                    $bal = StockMovement::where('item_id', $item->id)->sum('qty_base');
                    return bccomp((string) $bal, (string) $item->min_stock, 4) <= 0 && bccomp((string) $item->min_stock, '0', 4) > 0;
                })->count();
        }

        return Inertia::render('Dashboard', [
            'stats' => $stats,
            'recentSales' => $recentSales,
            'recentPurchases' => $recentPurchases,
            'can' => ['finance' => $canFinance, 'low_stock' => $canLowStock],
        ]);
    }
}
