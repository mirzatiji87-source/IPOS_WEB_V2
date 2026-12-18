<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PeriodSnapshot extends Model
{
    protected $fillable = ['accounting_period_id','account_id','opening_debit','opening_credit','movement_debit','movement_credit','closing_debit','closing_credit'];
    public function period(): BelongsTo { return $this->belongsTo(AccountingPeriod::class, 'accounting_period_id'); }
    public function account(): BelongsTo { return $this->belongsTo(Account::class); }
}
