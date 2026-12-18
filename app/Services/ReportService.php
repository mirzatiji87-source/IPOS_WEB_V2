<?php
namespace App\Services;

use App\Models\Account;
use App\Models\AccountMapping;
use App\Models\JournalEntryLine;
use App\Models\OpeningBalance;
use App\Models\Purchase;
use App\Models\PurchaseReturn;
use App\Models\SalesInvoice;
use App\Models\SalesReturn;
use Carbon\Carbon;

/**
 * Reporting service. Aggregations sum journal lines as decimal strings via bcmath
 * (no float accumulation) to keep trial balance and ledgers exact.
 */
class ReportService
{
    private function lineSums(int $accountId, ?string $from, ?string $to): array
    {
        $q = JournalEntryLine::where('account_id', $accountId)
            ->whereHas('journalEntry', function ($q) use ($from, $to) {
                $q->where('status', 'posted');
                if ($from !== null && $to !== null) $q->whereBetween('transaction_date', [$from, $to]);
                elseif ($from !== null) $q->whereDate('transaction_date', '<', $from);
                elseif ($to !== null) $q->whereDate('transaction_date', '<=', $to);
            });
        $d = '0.00'; $c = '0.00';
        foreach ($q->get(['debit', 'credit']) as $l) {
            $d = bcadd($d, (string) $l->debit, 2);
            $c = bcadd($c, (string) $l->credit, 2);
        }
        return [$d, $c];
    }

    public function generalLedger(string $from, string $to, ?int $accountId = null): array
    {
        $opening = $this->openingBalances($from);
        $q = JournalEntryLine::with(['account', 'journalEntry'])
            ->whereHas('journalEntry', fn ($qq) => $qq->where('status', 'posted')->whereBetween('transaction_date', [$from, $to]))
            ->when($accountId, fn ($qq) => $qq->where('account_id', $accountId))
            ->orderBy('account_id');
        $lines = $q->get();
        $grouped = [];
        foreach ($lines as $l) {
            $key = $l->account_id;
            if (!isset($grouped[$key])) {
                $grouped[$key] = [
                    'account' => $l->account, 'opening_debit' => $opening[$key]['debit'] ?? '0.00', 'opening_credit' => $opening[$key]['credit'] ?? '0.00',
                    'entries' => [],
                    'total_debit' => '0.00', 'total_credit' => '0.00',
                ];
            }
            $grouped[$key]['entries'][] = $l;
            $grouped[$key]['total_debit'] = bcadd($grouped[$key]['total_debit'], (string) $l->debit, 2);
            $grouped[$key]['total_credit'] = bcadd($grouped[$key]['total_credit'], (string) $l->credit, 2);
        }
        return array_values($grouped);
    }

    public function openingBalances(string $asOfDate): array
    {
        $result = [];
        $obs = OpeningBalance::whereDate('balance_date', '<', $asOfDate)->get();
        foreach ($obs as $ob) {
            $result[$ob->account_id] = [
                'debit' => bcadd($result[$ob->account_id]['debit'] ?? '0.00', (string) $ob->debit, 2),
                'credit' => bcadd($result[$ob->account_id]['credit'] ?? '0.00', (string) $ob->credit, 2),
            ];
        }
        $prior = JournalEntryLine::whereHas('journalEntry', fn ($q) => $q->where('status', 'posted')->whereDate('transaction_date', '<', $asOfDate))->get(['account_id', 'debit', 'credit']);
        foreach ($prior as $p) {
            $result[$p->account_id] = [
                'debit' => bcadd($result[$p->account_id]['debit'] ?? '0.00', (string) $p->debit, 2),
                'credit' => bcadd($result[$p->account_id]['credit'] ?? '0.00', (string) $p->credit, 2),
            ];
        }
        return $result;
    }

    public function trialBalance(string $from, string $to): array
    {
        $openings = $this->openingBalances($from);
        $accounts = Account::where('is_active', true)->orderBy('code')->get();
        $rows = [];
        $totalD = '0.00'; $totalC = '0.00';
        foreach ($accounts as $a) {
            $od = $openings[$a->id]['debit'] ?? '0.00';
            $oc = $openings[$a->id]['credit'] ?? '0.00';
            [$md, $mc] = $this->lineSums((int) $a->id, $from, $to);
            $balD = bcadd($od, $md, 2); $balC = bcadd($oc, $mc, 2);
            $net = bcsub($balD, $balC, 2);
            $rowD = bccomp($net, '0', 2) > 0 ? $net : '0.00';
            $rowC = bccomp($net, '0', 2) < 0 ? bcmul($net, '-1', 2) : '0.00';
            $rows[] = ['account' => $a, 'debit_balance' => $rowD, 'credit_balance' => $rowC];
            $totalD = bcadd($totalD, $rowD, 2); $totalC = bcadd($totalC, $rowC, 2);
        }
        return ['rows' => $rows, 'total_debit' => $totalD, 'total_credit' => $totalC, 'balanced' => bccomp($totalD, $totalC, 2) === 0];
    }

    public function incomeStatement(string $from, string $to): array
    {
        $accounts = Account::where('is_active', true)->whereIn('type', ['revenue', 'cogs', 'expense'])->orderBy('code')->get();
        $revenues = []; $cogs = []; $expenses = [];
        $revTotal = '0.00'; $cogsTotal = '0.00'; $expTotal = '0.00';
        foreach ($accounts as $a) {
            [$md, $mc] = $this->lineSums((int) $a->id, $from, $to);
            $amount = bcsub($mc, $md, 2);
            if ($a->type === 'revenue') {
                $revenues[] = ['account' => $a, 'amount' => $amount];
                $revTotal = bcadd($revTotal, $amount, 2);
            } elseif ($a->type === 'cogs') {
                $val = bcmul($amount, '-1', 2);
                $cogs[] = ['account' => $a, 'amount' => $val];
                $cogsTotal = bcadd($cogsTotal, $val, 2);
            } elseif ($a->type === 'expense') {
                $val = bcmul($amount, '-1', 2);
                $expenses[] = ['account' => $a, 'amount' => $val];
                $expTotal = bcadd($expTotal, $val, 2);
            }
        }
        $gross = bcsub($revTotal, $cogsTotal, 2);
        $net = bcsub($gross, $expTotal, 2);
        return ['revenues' => $revenues, 'cogs' => $cogs, 'expenses' => $expenses, 'revenue_total' => $revTotal, 'cogs_total' => $cogsTotal, 'gross_profit' => $gross, 'expense_total' => $expTotal, 'net_profit' => $net];
    }

    public function balanceSheet(string $asOf): array
    {
        $balances = [];
        foreach (OpeningBalance::whereDate('balance_date', '<=', $asOf)->get() as $ob) {
            $k = (int) $ob->account_id;
            $balances[$k] = [
                'debit' => bcadd($balances[$k]['debit'] ?? '0.00', (string) $ob->debit, 2),
                'credit' => bcadd($balances[$k]['credit'] ?? '0.00', (string) $ob->credit, 2),
            ];
        }
        $lines = JournalEntryLine::whereHas('journalEntry', fn ($q) => $q->where('status', 'posted')->whereDate('transaction_date', '<=', $asOf))
            ->get(['account_id', 'debit', 'credit']);
        foreach ($lines as $l) {
            $k = (int) $l->account_id;
            $balances[$k] = [
                'debit' => bcadd($balances[$k]['debit'] ?? '0.00', (string) $l->debit, 2),
                'credit' => bcadd($balances[$k]['credit'] ?? '0.00', (string) $l->credit, 2),
            ];
        }
        $assets = []; $liabs = []; $equity = [];
        $aTotal = '0.00'; $lTotal = '0.00'; $eTotal = '0.00';
        foreach (Account::where('is_active', true)->orderBy('code')->get() as $a) {
            $bal = $balances[$a->id] ?? ['debit' => '0.00', 'credit' => '0.00'];
            $netDebit = bcsub($bal['debit'], $bal['credit'], 2);
            if ($a->type === 'asset') {
                $assets[] = ['account' => $a, 'amount' => $netDebit];
                $aTotal = bcadd($aTotal, $netDebit, 2);
            }
            if ($a->type === 'liability') {
                $val = bcmul($netDebit, '-1', 2);
                $liabs[] = ['account' => $a, 'amount' => $val];
                $lTotal = bcadd($lTotal, $val, 2);
            }
            if ($a->type === 'equity') {
                $val = bcmul($netDebit, '-1', 2);
                $equity[] = ['account' => $a, 'amount' => $val];
                $eTotal = bcadd($eTotal, $val, 2);
            }
        }
        $is = $this->incomeStatement('0001-01-01', $asOf);
        $retained = $is['net_profit'];
        $leTotal = bcadd(bcadd($lTotal, $eTotal, 2), $retained, 2);
        return ['assets' => $assets, 'liabilities' => $liabs, 'equity' => $equity, 'retained_earnings' => $retained, 'assets_total' => $aTotal, 'liability_equity_total' => $leTotal, 'balanced' => bccomp($aTotal, $leTotal, 2) === 0];
    }

    private function agingBucket(int $daysOverdue): string
    {
        if ($daysOverdue <= 0) return 'current';
        if ($daysOverdue <= 30) return '1-30';
        if ($daysOverdue <= 60) return '31-60';
        if ($daysOverdue <= 90) return '61-90';
        return '>90';
    }

    public function arAging(?string $asOf = null): array
    {
        $asOf = $asOf ?? now()->toDateString();
        return SalesInvoice::with('customer')->where('status', 'posted')->where('outstanding', '>', 0)->get()
            ->map(function ($inv) use ($asOf) {
                $due = $inv->due_date ? $inv->due_date->toDateString() : $inv->transaction_date->toDateString();
                $days = (int) Carbon::parse($due)->diffInDays(Carbon::parse($asOf), false);
                return ['invoice' => $inv, 'bucket' => $this->agingBucket($days), 'days_overdue' => max(0, $days)];
            })->values()->all();
    }

    public function apAging(?string $asOf = null): array
    {
        $asOf = $asOf ?? now()->toDateString();
        $returnByPurchase = [];
        foreach (PurchaseReturn::where('status', 'posted')->whereNotNull('purchase_id')->get(['purchase_id', 'grand_total']) as $r) {
            $pid = (int) $r->purchase_id;
            $returnByPurchase[$pid] = bcadd($returnByPurchase[$pid] ?? '0.00', (string) $r->grand_total, 2);
        }
        $rows = [];
        foreach (Purchase::with('supplier')->where('status', 'posted')->get() as $p) {
            $outstanding = bcsub(bcsub((string) $p->grand_total, (string) $p->paid_amount, 2), $returnByPurchase[(int) $p->id] ?? '0.00', 2);
            if (bccomp($outstanding, '0', 2) <= 0) continue;
            $due = $p->due_date ? $p->due_date->toDateString() : $p->transaction_date->toDateString();
            $days = (int) Carbon::parse($due)->diffInDays(Carbon::parse($asOf), false);
            $p->setAttribute('report_outstanding', $outstanding);
            $rows[] = ['purchase' => $p, 'bucket' => $this->agingBucket($days), 'days_overdue' => max(0, $days), 'outstanding' => $outstanding];
        }
        return $rows;
    }

    public function customerSales(string $from, string $to): array
    {
        $rows = [];
        foreach (SalesInvoice::where('status', 'posted')->whereBetween('transaction_date', [$from, $to])->get() as $inv) {
            $id = (int) ($inv->customer_id ?? 0);
            if (!isset($rows[$id])) $rows[$id] = ['customer_id' => $inv->customer_id, 'customer_name' => $inv->customer_name ?? '(Tanpa pelanggan)', 'sales_total' => '0.00', 'returns_total' => '0.00'];
            $rows[$id]['sales_total'] = bcadd($rows[$id]['sales_total'], (string) $inv->grand_total, 2);
        }
        foreach (SalesReturn::with('customer')->where('status', 'posted')->whereBetween('transaction_date', [$from, $to])->get() as $ret) {
            $id = (int) ($ret->customer_id ?? 0);
            if (!isset($rows[$id])) $rows[$id] = ['customer_id' => $ret->customer_id, 'customer_name' => $ret->customer?->name ?? '(Tanpa pelanggan)', 'sales_total' => '0.00', 'returns_total' => '0.00'];
            $rows[$id]['returns_total'] = bcadd($rows[$id]['returns_total'], (string) $ret->grand_total, 2);
        }
        foreach ($rows as &$r) {
            $r['net_sales'] = bcsub($r['sales_total'], $r['returns_total'], 2);
        }
        unset($r);
        usort($rows, fn ($a, $b) => bccomp($a['net_sales'], $b['net_sales'], 2));
        return array_values($rows);
    }

    public function accountLedger(string $mappingKey, string $from, string $to): array
    {
        $mapping = AccountMapping::where('key', $mappingKey)->first();
        if (!$mapping || !$mapping->account_id) return ['account' => null, 'opening_balance' => '0.00', 'rows' => [], 'closing_balance' => '0.00'];
        $account = Account::find($mapping->account_id);
        $opening = $this->lineSums((int) $mapping->account_id, $from, null);
        $running = bcsub($opening[0], $opening[1], 2);
        $openingNet = $running;
        $lines = JournalEntryLine::with('journalEntry')
            ->where('account_id', $mapping->account_id)
            ->whereHas('journalEntry', fn ($q) => $q->where('status', 'posted')->whereBetween('transaction_date', [$from, $to]))
            ->orderBy('journal_entry_id')->orderBy('id')->get();
        $rows = [];
        foreach ($lines as $l) {
            $running = bcadd($running, bcsub((string) $l->debit, (string) $l->credit, 2), 2);
            $rows[] = [
                'journal_id' => $l->journal_entry_id,
                'date' => optional($l->journalEntry?->transaction_date)->format('Y-m-d'),
                'document_number' => $l->journalEntry?->document_number,
                'source_type' => $l->journalEntry?->source_type,
                'source_number' => $l->journalEntry?->source_number,
                'memo' => $l->journalEntry?->memo,
                'debit' => (string) $l->debit,
                'credit' => (string) $l->credit,
                'balance' => $running,
            ];
        }
        return ['account' => $account, 'opening_balance' => $openingNet, 'rows' => $rows, 'closing_balance' => $running];
    }
}
