<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CashTransaction extends Model
{
    protected $fillable = ['document_number','transaction_date','type','account_id','counter_account_id','bank_id','from_account_id','to_account_id','amount','reference','status','posted_at','idempotency_key','memo','created_by'];
    protected $casts = ['transaction_date' => 'date', 'posted_at' => 'datetime'];
    public function account(): BelongsTo { return $this->belongsTo(Account::class); }
    public function counterAccount(): BelongsTo { return $this->belongsTo(Account::class, 'counter_account_id'); }
    public function bank(): BelongsTo { return $this->belongsTo(Bank::class); }
}
