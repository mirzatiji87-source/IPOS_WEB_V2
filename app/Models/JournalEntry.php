<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class JournalEntry extends Model
{
    protected $fillable = ['document_number','transaction_date','posted_at','source_type','source_id','source_number','status','reverses_journal_entry_id','reversed_by_journal_entry_id','idempotency_key','memo','created_by'];
    protected $casts = ['transaction_date' => 'date', 'posted_at' => 'datetime'];
    public function lines(): HasMany { return $this->hasMany(JournalEntryLine::class); }
    public function creator(): BelongsTo { return $this->belongsTo(User::class, 'created_by'); }

    public function isBalanced(): bool
    {
        $d = (string) $this->lines()->sum('debit');
        $c = (string) $this->lines()->sum('credit');
        return bccomp($d, $c, 2) === 0 && bccomp($d, '0', 2) > 0;
    }
}
