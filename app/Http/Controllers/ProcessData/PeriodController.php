<?php
namespace App\Http\Controllers\ProcessData;

use App\Http\Controllers\Controller;
use App\Models\Account;
use App\Models\AccountingPeriod;
use App\Models\JournalEntryLine;
use App\Models\OpeningBalance;
use App\Models\PeriodRun;
use App\Models\PeriodSnapshot;
use App\Services\AuditService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;

class PeriodController extends Controller
{
    public function __construct(private AuditService $audit) {}

    public function index(Request $request)
    {
        $this->authorize('accounting.view');
        $periods = AccountingPeriod::orderBy('year')->orderBy('month')->get();
        return Inertia::render('ProcessData/Periods', ['periods' => $periods, 'runs' => PeriodRun::latest()->limit(20)->get()]);
    }

    public function preview(Request $request)
    {
        $this->authorize('accounting.view');
        $request->validate(['year' => 'required|integer', 'month' => 'required|integer|between:1,12']);
        $y = (int) $request->year; $m = (int) $request->month;
        $from = sprintf('%04d-%02d-01', $y, $m);
        $to = date('Y-m-t', strtotime($from));
        $accounts = Account::where('is_active', true)->orderBy('code')->get();
        $rows = [];
        $totD = '0.00'; $totC = '0.00';
        foreach ($accounts as $a) {
            $d = '0.00'; $c = '0.00';
            foreach (JournalEntryLine::where('account_id', $a->id)->whereHas('journalEntry', fn ($q) => $q->where('status', 'posted')->whereBetween('transaction_date', [$from, $to]))->get() as $l) {
                $d = bcadd($d, (string) $l->debit, 2);
                $c = bcadd($c, (string) $l->credit, 2);
            }
            $totD = bcadd($totD, $d, 2);
            $totC = bcadd($totC, $c, 2);
            $rows[] = ['account_code' => $a->code, 'account_name' => $a->name, 'debit' => $d, 'credit' => $c];
        }
        return Inertia::render('ProcessData/PeriodPreview', ['preview' => ['year' => $y, 'month' => $m, 'from' => $from, 'to' => $to, 'rows' => $rows, 'total_debit' => $totD, 'total_credit' => $totC, 'balanced' => bccomp($totD, $totC, 2) === 0]]);
    }

    private function openingAt(string $from): array
    {
        $result = [];
        $add = function (int $accountId, string $d, string $c) use (&$result) {
            if (!isset($result[$accountId])) $result[$accountId] = ['debit' => '0.00', 'credit' => '0.00'];
            $result[$accountId]['debit'] = bcadd($result[$accountId]['debit'], $d, 2);
            $result[$accountId]['credit'] = bcadd($result[$accountId]['credit'], $c, 2);
        };
        foreach (OpeningBalance::whereDate('balance_date', '<', $from)->get() as $ob) {
            $add((int) $ob->account_id, (string) $ob->debit, (string) $ob->credit);
        }
        $lines = JournalEntryLine::whereHas('journalEntry', fn ($q) => $q->where('status', 'posted')->whereDate('transaction_date', '<', $from))->get();
        foreach ($lines as $l) {
            $add((int) $l->account_id, (string) $l->debit, (string) $l->credit);
        }
        return $result;
    }

    public function processMonthly(Request $request)
    {
        $this->authorize('accounting.update');
        $request->validate(['year' => 'required|integer', 'month' => 'required|integer|between:1,12']);
        $y = (int) $request->year; $m = (int) $request->month;

        if ($m > 1) {
            $closedMonths = AccountingPeriod::where('year', $y)->where('month', '<', $m)->where('status', 'closed')
                ->pluck('month')->map(fn ($v) => (int) $v)->all();
            $missing = array_values(array_diff(range(1, $m - 1), $closedMonths));
            if (!empty($missing)) {
                $names = array_map(fn ($mm) => sprintf('%04d-%02d', $y, $mm), $missing);
                throw ValidationException::withMessages(['period' => 'Periode sebelumnya belum closed: ' . implode(', ', $names) . '. Proses harus berurutan.']);
            }
        }

        $period = AccountingPeriod::firstOrCreate(['year' => $y, 'month' => $m], ['status' => 'open']);
        $hasSuccess = PeriodRun::where('year', $y)->where('month', $m)->where('type', 'monthly')->where('status', 'success')->exists();
        if ($hasSuccess && $period->status === 'closed') {
            return $this->backWith('Periode sudah diproses (idempotent, tidak digandakan).');
        }

        $attempt = PeriodRun::where('year', $y)->where('month', $m)->where('type', 'monthly')->count();
        $key = $attempt === 0 ? "monthly:{$y}:{$m}" : "monthly:{$y}:{$m}:run:" . ($attempt + 1);

        $run = PeriodRun::create([
            'year' => $y, 'month' => $m, 'type' => 'monthly', 'status' => 'running',
            'idempotency_key' => $key, 'started_at' => now(), 'created_by' => $request->user()->id,
        ]);

        try {
            DB::transaction(function () use ($y, $m, $run, $key, $request) {
                $period = AccountingPeriod::where('year', $y)->where('month', $m)->lockForUpdate()->firstOrFail();
                $from = sprintf('%04d-%02d-01', $y, $m);
                $to = date('Y-m-t', strtotime($from));

                PeriodSnapshot::where('accounting_period_id', $period->id)->delete();

                $opening = $this->openingAt($from);
                $accounts = Account::where('is_active', true)->orderBy('code')->get();
                foreach ($accounts as $a) {
                    $openingD = $opening[$a->id]['debit'] ?? '0.00';
                    $openingC = $opening[$a->id]['credit'] ?? '0.00';
                    $movD = '0.00'; $movC = '0.00';
                    foreach (JournalEntryLine::where('account_id', $a->id)->whereHas('journalEntry', fn ($q) => $q->where('status', 'posted')->whereBetween('transaction_date', [$from, $to]))->get() as $l) {
                        $movD = bcadd($movD, (string) $l->debit, 2);
                        $movC = bcadd($movC, (string) $l->credit, 2);
                    }
                    PeriodSnapshot::create([
                        'accounting_period_id' => $period->id, 'account_id' => $a->id,
                        'opening_debit' => $openingD, 'opening_credit' => $openingC,
                        'movement_debit' => $movD, 'movement_credit' => $movC,
                        'closing_debit' => bcadd($openingD, $movD, 2),
                        'closing_credit' => bcadd($openingC, $movC, 2),
                    ]);
                }
                $period->update(['status' => 'closed', 'processed_at' => now(), 'processed_by' => $request->user()->id, 'idempotency_key' => $key]);
                $run->update(['status' => 'success', 'finished_at' => now()]);
                $this->audit->log('period_monthly_closed', $period, [], ['year' => $y, 'month' => $m, 'run_id' => $run->id]);
            });
        } catch (\Throwable $e) {
            $run->update(['status' => 'failed', 'finished_at' => now(), 'error_message' => $e->getMessage()]);
            throw $e;
        }
        return $this->backWith("Proses bulanan {$y}-{$m} selesai.");
    }

    public function processYearly(Request $request)
    {
        $this->authorize('accounting.update');
        $request->validate(['year' => 'required|integer']);
        $y = (int) $request->year;
        $closedMonths = AccountingPeriod::where('year', $y)->where('status', 'closed')->pluck('month')->map(fn ($v) => (int) $v)->unique()->all();
        $missing = array_values(array_diff(range(1, 12), $closedMonths));
        if (!empty($missing)) {
            throw ValidationException::withMessages(['period' => "Proses tahunan butuh 12 bulan closed. Belum closed: " . implode(', ', $missing) . '.']);
        }
        $key = "yearly:{$y}";
        if (PeriodRun::where('idempotency_key', $key)->where('status', 'success')->exists()) {
            return $this->backWith('Proses tahunan sudah dijalankan (idempotent).');
        }

        $dec = AccountingPeriod::where('year', $y)->where('month', 12)->firstOrFail();
        $activeAccounts = Account::where('is_active', true)->count();
        $snapCount = PeriodSnapshot::where('accounting_period_id', $dec->id)->count();
        if ($activeAccounts === 0 || $snapCount < $activeAccounts) {
            throw ValidationException::withMessages(['period' => 'Snapshot Desember tidak lengkap. Proses ulang bulan Desember terlebih dahulu.']);
        }
        $bad = 0;
        foreach (PeriodSnapshot::where('accounting_period_id', $dec->id)->get() as $s) {
            $cd = bcadd((string) $s->opening_debit, (string) $s->movement_debit, 2);
            $cc = bcadd((string) $s->opening_credit, (string) $s->movement_credit, 2);
            if (bccomp($cd, (string) $s->closing_debit, 2) !== 0 || bccomp($cc, (string) $s->closing_credit, 2) !== 0) $bad++;
        }
        if ($bad > 0) {
            throw ValidationException::withMessages(['period' => "Snapshot Desember tidak konsisten pada {$bad} akun. Proses ulang bulan Desember."]);
        }

        $run = PeriodRun::create(['year' => $y, 'month' => 12, 'type' => 'yearly', 'status' => 'running', 'idempotency_key' => $key, 'started_at' => now(), 'created_by' => $request->user()->id]);
        try {
            DB::transaction(function () use ($y, $run, $dec, $snapCount) {
                // Closing entry laba ditahan TIDAK dibuat otomatis: aturan/mapping belum disetujui (BLOCKED).
                // Yearly run = validasi 12 bulan closed + verifikasi snapshot Desember + audit trail.
                $run->update(['status' => 'success', 'finished_at' => now()]);
                $this->audit->log('period_yearly_closed', $dec, [], ['year' => $y, 'run_id' => $run->id, 'december_snapshots' => $snapCount, 'closing_entry' => 'BLOCKED_NO_APPROVED_MAPPING']);
            });
        } catch (\Throwable $e) {
            $run->update(['status' => 'failed', 'finished_at' => now(), 'error_message' => $e->getMessage()]);
            throw $e;
        }
        return $this->backWith("Proses tahunan {$y} selesai (snapshot Desember tervalidasi; jurnal closing laba ditahan BLOCKED tanpa mapping/aturan resmi).");
    }

    public function markReprocess(Request $request)
    {
        $this->authorize('accounting.update');
        $request->validate(['year' => 'required|integer', 'month' => 'required|integer|between:1,12']);
        $y = (int) $request->year; $m = (int) $request->month;
        $period = AccountingPeriod::where('year', $y)->where('month', $m)->first();
        if (!$period) {
            throw ValidationException::withMessages(['period' => 'Periode target tidak ditemukan.']);
        }
        $willMark = AccountingPeriod::where(fn ($q) => $q->where('year', '>', $y)->orWhere(fn ($w) => $w->where('year', $y)->where('month', '>=', $m)))
            ->whereIn('status', ['closed', 'needs_reprocess'])->exists();
        if (!$willMark) {
            throw ValidationException::withMessages(['period' => 'Tidak ada periode closed yang dapat ditandai proses ulang.']);
        }
        DB::transaction(function () use ($y, $m, $request) {
            $periods = AccountingPeriod::where(fn ($q) => $q->where('year', '>', $y)->orWhere(fn ($w) => $w->where('year', $y)->where('month', '>=', $m)))
                ->whereIn('status', ['closed', 'needs_reprocess'])->get();
            foreach ($periods as $p) {
                $p->update(['status' => 'needs_reprocess']);
                $this->audit->log('period_mark_reprocess', $p, [], ['requested_year' => $y, 'requested_month' => $m, 'by' => $request->user()->id]);
            }
        });
        return $this->backWith('Periode terkait ditandai needs_reprocess; proses ulang bulanan berurutan untuk memperbarui snapshot.');
    }
}
