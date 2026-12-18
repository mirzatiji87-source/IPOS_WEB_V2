<?php
namespace App\Services;

use App\Models\AccountMapping;
use App\Models\DocumentSequence;
use App\Models\JournalEntry;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use RuntimeException;

/**
 * Double-entry journal engine.
 * Idempotent by idempotency_key, source ref stored, debit==credit enforced.
 */
class JournalService
{
    public function __construct(private DocumentNumberService $numbers) {}

    /**
     * @param array $lines [['account_id'=>int,'debit'=>'x','credit'=>'y','memo'=>null], ...]
     */
    public function post(string $sourceType, int $sourceId, ?string $sourceNumber, string $date, array $lines, ?string $idempotencyKey = null, ?string $memo = null, ?int $userId = null): JournalEntry
    {
        // Idempotency check first (outside tx for fast path)
        if ($idempotencyKey) {
            $existing = JournalEntry::where('idempotency_key', $idempotencyKey)->first();
            if ($existing) return $existing;
        }

        $debit = '0.00'; $credit = '0.00';
        foreach ($lines as $l) {
            $debit = bcadd($debit, (string) ($l['debit'] ?? 0), 2);
            $credit = bcadd($credit, (string) ($l['credit'] ?? 0), 2);
        }
        if (bccomp($debit, $credit, 2) !== 0) {
            throw ValidationException::withMessages(['journal' => "Jurnal tidak seimbang. Debit {$debit}, Kredit {$credit}."]);
        }
        if (bccomp($debit, '0', 2) <= 0) {
            throw ValidationException::withMessages(['journal' => 'Jurnal kosong tidak boleh diposting.']);
        }

        // Period guard: closed period blocks posting (unless explicitly allowed)
        $period = \App\Models\AccountingPeriod::where('year', (int) substr($date, 0, 4))
            ->where('month', (int) substr($date, 5, 2))->first();
        if ($period && $period->isClosed()) {
            throw ValidationException::withMessages(['period' => "Periode {$period->year}-".str_pad((string)$period->month,2,'0',STR_PAD_LEFT)." sudah ditutup."]);
        }

        return DB::transaction(function () use ($sourceType, $sourceId, $sourceNumber, $date, $lines, $idempotencyKey, $memo, $userId) {
            if ($idempotencyKey) {
                $existing = JournalEntry::where('idempotency_key', $idempotencyKey)->lockForUpdate()->first();
                if ($existing) return $existing;
            }
            $number = $this->numbers->next('JE', 'JE-', 6);
            $entry = JournalEntry::create([
                'document_number' => $number,
                'transaction_date' => $date,
                'posted_at' => now(),
                'source_type' => $sourceType,
                'source_id' => $sourceId,
                'source_number' => $sourceNumber,
                'status' => 'posted',
                'idempotency_key' => $idempotencyKey,
                'memo' => $memo,
                'created_by' => $userId,
            ]);
            foreach ($lines as $l) {
                $entry->lines()->create([
                    'account_id' => $l['account_id'],
                    'debit' => $l['debit'] ?? '0.00',
                    'credit' => $l['credit'] ?? '0.00',
                    'memo' => $l['memo'] ?? null,
                ]);
            }
            return $entry;
        });
    }

    public function reverse(JournalEntry $entry, string $date, ?int $userId = null, ?string $memo = null): JournalEntry
    {
        if ($entry->status !== 'posted') {
            throw ValidationException::withMessages(['journal' => 'Hanya jurnal posted yang dapat direversal.']);
        }
        $lines = $entry->lines()->get()->map(fn ($l) => [
            'account_id' => $l->account_id,
            'debit' => (string) $l->credit,
            'credit' => (string) $l->debit,
            'memo' => $l->memo,
        ])->all();

        $reversal = $this->post($entry->source_type . ':reversal', $entry->id, $entry->document_number, $date, $lines, 'rev:' . $entry->id, $memo ?? ('Reversal ' . $entry->document_number), $userId);
        $entry->update(['status' => 'reversed', 'reversed_by_journal_entry_id' => $reversal->id]);
        $reversal->update(['reverses_journal_entry_id' => $entry->id]);
        return $reversal;
    }

    public function accountFor(string $key): int
    {
        $mapping = AccountMapping::where('key', $key)->first();
        if (!$mapping || !$mapping->account_id) {
            throw ValidationException::withMessages(['mapping' => "Account mapping {$key} belum diatur. Posting ditolak."]);
        }
        return (int) $mapping->account_id;
    }

    public function hasMapping(string $key): bool
    {
        return AccountMapping::where('key', $key)->whereNotNull('account_id')->exists();
    }
}
