<?php
namespace App\Http\Controllers\Accounting;

use App\Http\Controllers\Controller;
use App\Models\Account;
use App\Models\AccountMapping;
use App\Models\CashTransaction;
use App\Models\JournalEntry;
use App\Models\JournalEntryLine;
use App\Models\OpeningBalance;
use App\Services\AuditService;
use App\Services\DocumentNumberService;
use App\Services\JournalService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;

class AccountController extends Controller
{
    public function __construct(private JournalService $journal, private DocumentNumberService $numbers) {}

    public function index(Request $request)
    {
        $this->authorize('accounting.view');
        $q = Account::query()->when($request->search, fn ($qq) => $qq->where(fn ($w) => $w->where('code', 'like', "%{$request->search}%")->orWhere('name', 'like', "%{$request->search}%")));
        return Inertia::render('Accounting/Accounts', ['accounts' => $this->paginateProps($q->orderBy('code')), 'filters' => $request->only('search')]);
    }
    public function store(Request $request)
    {
        $this->authorize('accounting.create');
        $data = $request->validate([
            'code' => 'required|string|max:50|unique:accounts,code',
            'name' => 'required|string|max:255',
            'type' => 'required|in:asset,liability,equity,revenue,cogs,expense',
            'normal_balance' => 'nullable|in:debit,credit',
            'subledger_type' => 'nullable|in:ar,ap,inventory',
            'notes' => 'nullable|string',
        ]);
        Account::create([
            'code' => $data['code'],
            'name' => $data['name'],
            'type' => $data['type'],
            'normal_balance' => $data['normal_balance'] ?? 'debit',
            'subledger_type' => $data['subledger_type'] ?? null,
            'notes' => $data['notes'] ?? null,
            'is_active' => $request->boolean('is_active', true),
            'is_control' => $request->boolean('is_control'),
        ]);
        return $this->backWith('Akun dibuat.');
    }
    public function update(Request $request, Account $account)
    {
        $this->authorize('accounting.update');
        $data = $request->validate([
            'code' => 'required|string|max:50|unique:accounts,code,' . $account->id,
            'name' => 'required|string|max:255',
            'type' => 'nullable|in:asset,liability,equity,revenue,cogs,expense',
            'normal_balance' => 'nullable|in:debit,credit',
            'subledger_type' => 'nullable|in:ar,ap,inventory',
            'notes' => 'nullable|string',
        ]);
        $account->update([
            'code' => $data['code'],
            'name' => $data['name'],
            'type' => $data['type'] ?? $account->type,
            'normal_balance' => $data['normal_balance'] ?? $account->normal_balance,
            'subledger_type' => array_key_exists('subledger_type', $data) ? $data['subledger_type'] : $account->subledger_type,
            'notes' => $data['notes'] ?? $account->notes,
            'is_active' => $request->boolean('is_active'),
            'is_control' => $request->boolean('is_control'),
        ]);
        return $this->backWith('Akun diperbarui.');
    }
    public function destroy(Request $request, Account $account)
    {
        $this->authorize('accounting.update');
        $used = [];
        if (AccountMapping::where('account_id', $account->id)->exists()) $used[] = 'mapping akun';
        if (JournalEntryLine::where('account_id', $account->id)->exists()) $used[] = 'jurnal';
        if (OpeningBalance::where('account_id', $account->id)->exists()) $used[] = 'saldo awal';
        if (CashTransaction::where('account_id', $account->id)->orWhere('counter_account_id', $account->id)
            ->orWhere('from_account_id', $account->id)->orWhere('to_account_id', $account->id)->exists()) {
            $used[] = 'transaksi kas';
        }
        if (!empty($used)) {
            return $this->backWith('Akun tidak dapat dinonaktifkan karena masih dirujuk oleh: ' . implode(', ', $used) . '.', 'error');
        }
        $account->update(['is_active' => false]);
        app(AuditService::class)->log('account.deactivate', $account, ['is_active' => true], ['is_active' => false]);
        return $this->backWith('Akun dinonaktifkan.');
    }
    public function mappings(Request $request)
    {
        $this->authorize('accounting.view');
        return Inertia::render('Accounting/Mappings', ['mappings' => AccountMapping::with('account')->get(), 'accounts' => Account::where('is_active', true)->orderBy('code')->get(), 'canManage' => $request->user()->can('accounting.update')]);
    }
    public function updateMapping(Request $request)
    {
        $this->authorize('accounting.update');
        $request->validate(['key' => 'required|string', 'account_id' => 'required|exists:accounts,id']);
        $m = AccountMapping::updateOrCreate(['key' => $request->key], ['label' => $request->input('label', $request->key), 'account_id' => $request->account_id]);
        app(AuditService::class)->log('account_mapping.update', $m, [], ['account_id' => $request->account_id]);
        return $this->backWith('Mapping disimpan.');
    }

    public function journals(Request $request)
    {
        $this->authorize('accounting.view');
        $q = JournalEntry::with('lines.account')->when($request->from, fn ($qq) => $qq->whereDate('transaction_date', '>=', $request->from))->when($request->to, fn ($qq) => $qq->whereDate('transaction_date', '<=', $request->to));
        return Inertia::render('Accounting/Journals', ['journals' => $this->paginateProps($q->latest('transaction_date')), 'accounts' => Account::where('is_active', true)->orderBy('code')->get(['id','code','name']), 'filters' => $request->only('from','to')]);
    }
    public function storeJournal(Request $request)
    {
        $this->authorize('accounting.create');
        $data = $request->validate([
            'transaction_date' => 'required|date',
            'memo' => 'nullable|string',
            'lines' => 'required|array|min:2',
            'lines.*.account_id' => 'required|exists:accounts,id',
            'lines.*.debit' => 'nullable|numeric|min:0',
            'lines.*.credit' => 'nullable|numeric|min:0',
        ]);
        $entry = $this->journal->post('ManualJournal', 0, null, $data['transaction_date'], $data['lines'], 'manual:' . Str::uuid(), $data['memo'] ?? 'Jurnal manual', $request->user()->id);
        return $this->backWith('Jurnal ' . $entry->document_number . ' diposting.');
    }
    public function reverseJournal(Request $request, JournalEntry $journal)
    {
        $this->authorize('accounting.update');
        $request->validate(['transaction_date' => 'required|date']);
        $rev = $this->journal->reverse($journal, $request->transaction_date, $request->user()->id);
        return $this->backWith('Jurnal direversal: ' . $rev->document_number);
    }

    public function cash(Request $request)
    {
        $this->authorize('accounting.view');
        $q = CashTransaction::with(['account','counterAccount'])->latest();
        return Inertia::render('Accounting/Cash', ['cash' => $this->paginateProps($q), 'accounts' => Account::where('is_active', true)->orderBy('code')->get()]);
    }
    public function storeCash(Request $request)
    {
        $this->authorize('accounting.create');
        $data = $request->validate([
            'transaction_date' => 'required|date',
            'type' => 'required|in:in,out,transfer',
            'account_id' => 'required|exists:accounts,id',
            'counter_account_id' => 'nullable|exists:accounts,id',
            'from_account_id' => 'nullable|exists:accounts,id',
            'to_account_id' => 'nullable|exists:accounts,id',
            'amount' => 'required|numeric|gt:0',
            'memo' => 'nullable|string',
            'reference' => 'nullable|string|max:100',
        ]);
        if ($data['type'] !== 'transfer' && empty($data['counter_account_id'])) {
            throw ValidationException::withMessages(['counter_account_id' => 'Akun lawan wajib untuk kas masuk/keluar.']);
        }
        if ($data['type'] === 'transfer' && (empty($data['from_account_id']) || empty($data['to_account_id']))) {
            throw ValidationException::withMessages(['from_account_id' => 'Transfer wajib akun asal dan tujuan.']);
        }
        if ($data['type'] === 'transfer' && (int) $data['from_account_id'] === (int) $data['to_account_id']) {
            throw ValidationException::withMessages(['to_account_id' => 'Akun asal dan tujuan transfer tidak boleh sama.']);
        }
        $tx = DB::transaction(function () use ($data, $request) {
            $doc = CashTransaction::create([
                'document_number' => $this->numbers->next('CASH', 'CASH-', 6),
                'transaction_date' => $data['transaction_date'],
                'type' => $data['type'],
                'account_id' => $data['account_id'],
                'counter_account_id' => $data['counter_account_id'] ?? null,
                'from_account_id' => $data['from_account_id'] ?? null,
                'to_account_id' => $data['to_account_id'] ?? null,
                'amount' => $data['amount'],
                'reference' => $data['reference'] ?? null,
                'status' => 'posted', 'posted_at' => now(),
                'idempotency_key' => 'cash:' . Str::uuid(),
                'memo' => $data['memo'] ?? null,
                'created_by' => $request->user()->id,
            ]);
            if ($data['type'] === 'transfer') {
                $lines = [
                    ['account_id' => $data['to_account_id'], 'debit' => (string) $data['amount'], 'credit' => '0.00'],
                    ['account_id' => $data['from_account_id'], 'debit' => '0.00', 'credit' => (string) $data['amount']],
                ];
            } elseif ($data['type'] === 'in') {
                $lines = [
                    ['account_id' => $data['account_id'], 'debit' => (string) $data['amount'], 'credit' => '0.00'],
                    ['account_id' => $data['counter_account_id'], 'debit' => '0.00', 'credit' => (string) $data['amount']],
                ];
            } else {
                $lines = [
                    ['account_id' => $data['counter_account_id'], 'debit' => (string) $data['amount'], 'credit' => '0.00'],
                    ['account_id' => $data['account_id'], 'debit' => '0.00', 'credit' => (string) $data['amount']],
                ];
            }
            $this->journal->post('CashTransaction', $doc->id, $doc->document_number, $data['transaction_date'], $lines, 'cashje:' . $doc->id, $data['memo'] ?? null, $request->user()->id);
            app(AuditService::class)->log('cash_transaction.post', $doc, [], ['type' => $doc->type, 'amount' => $doc->amount]);
            return $doc;
        });
        return $this->backWith('Kas diposting.');
    }

    public function openings(Request $request)
    {
        $this->authorize('accounting.view');
        return Inertia::render('Accounting/Openings', ['openings' => $this->paginateProps(OpeningBalance::with('account')->latest()), 'accounts' => Account::where('is_active', true)->get()]);
    }
    public function storeOpening(Request $request)
    {
        $this->authorize('accounting.create');
        $data = $request->validate([
            'account_id' => 'required|exists:accounts,id',
            'balance_date' => 'required|date',
            'debit' => 'nullable|numeric|min:0',
            'credit' => 'nullable|numeric|min:0',
            'notes' => 'nullable|string',
        ]);
        $debit = (string) ($data['debit'] ?? '0');
        $credit = (string) ($data['credit'] ?? '0');
        if (bccomp($debit, '0', 2) < 0 || bccomp($credit, '0', 2) < 0) {
            throw ValidationException::withMessages(['debit' => 'Debit/kredit tidak boleh negatif.']);
        }
        if (bccomp($debit, '0', 2) === 0 && bccomp($credit, '0', 2) === 0) {
            throw ValidationException::withMessages(['debit' => 'Saldo awal harus memiliki nilai debit atau kredit.']);
        }
        if (bccomp($debit, '0', 2) > 0 && bccomp($credit, '0', 2) > 0) {
            throw ValidationException::withMessages(['debit' => 'Isi hanya satu sisi: debit atau kredit.']);
        }
        $exists = OpeningBalance::where('account_id', $data['account_id'])
            ->whereDate('balance_date', $data['balance_date'])->exists();
        if ($exists) {
            throw ValidationException::withMessages(['balance_date' => 'Saldo awal untuk akun dan tanggal ini sudah ada.']);
        }
        OpeningBalance::create([
            'account_id' => $data['account_id'],
            'balance_date' => $data['balance_date'],
            'debit' => $debit,
            'credit' => $credit,
            'notes' => $data['notes'] ?? null,
        ]);
        return $this->backWith('Saldo awal disimpan.');
    }
}
